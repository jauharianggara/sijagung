<?php

namespace common\components;

use Yii;

/**
 * SPBE F.5 — Pelindungan & integritas berkas log berbasis rantai hash SHA-256.
 *
 * Menyegel berkas log dari sumber terpisah (untrusted_web, app_internal, trusted_os)
 * ke dalam manifes JSON-lines berantai (prev_chain_hash -> chain_hash) agar setiap
 * modifikasi, penghapusan baris, atau pemotongan berkas log dapat dideteksi.
 *
 * Nilai rahasia/isi baris log tidak pernah ditulis ke manifes — hanya metadata
 * berkas (path, size, mtime, mode, source_trust, file_sha256, chain_hash).
 */
class LogIntegrity
{
    const GENESIS = 'GENESIS';

    /**
     * Daftar berkas log bawaan yang dipantau & disegel sesuai platform.
     *
     * @return array<int, array{path:string, trust:string}>
     */
    public static function defaultTargets()
    {
        $targets = [
            [
                'path' => Yii::getAlias('@backend/runtime/logs/app.log'),
                'trust' => 'app_internal',
            ],
            [
                'path' => Yii::getAlias('@backend/runtime/logs/audit.log'),
                'trust' => 'app_internal',
            ],
        ];

        if (DIRECTORY_SEPARATOR === '/') {
            $targets[] = [
                'path' => '/www/wwwlogs/sijagung.synergyinfinity.id.log',
                'trust' => 'untrusted_web',
            ];
            $targets[] = [
                'path' => '/www/wwwlogs/sijagung.synergyinfinity.id.error.log',
                'trust' => 'untrusted_web',
            ];
            $targets[] = [
                'path' => '/www/server/php/83/var/log/php-fpm.log',
                'trust' => 'trusted_os',
            ];
            $targets[] = [
                'path' => '/var/log/auth.log',
                'trust' => 'trusted_os',
            ];
        }

        return $targets;
    }

    /**
     * Lokasi manifes integritas bawaan (di luar webroot; di Linux milik root di /root/backup-sijagung/).
     */
    public static function defaultManifestPath()
    {
        if (DIRECTORY_SEPARATOR === '/' && is_dir('/root/backup-sijagung')) {
            return '/root/backup-sijagung/log-integrity/manifest.jsonl';
        }
        return Yii::getAlias('@console/runtime/log-integrity/manifest.jsonl');
    }

    /**
     * Hitung hash rantai SHA-256 deterministik untuk satu entri manifes.
     */
    public static function computeChainHash($prevChainHash, $ts, $path, $size, $fileSha256)
    {
        $payload = $prevChainHash . '|' . $ts . '|' . $path . '|' . $size . '|' . $fileSha256;
        return hash('sha256', $payload);
    }

    /**
     * Ambil chain_hash terakhir dari manifes (atau GENESIS bila belum ada).
     */
    public static function lastChainHash($manifestPath)
    {
        if (!is_file($manifestPath)) {
            return self::GENESIS;
        }
        $lines = @file($manifestPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines) {
            return self::GENESIS;
        }
        $last = json_decode(end($lines), true);
        if (!is_array($last) || empty($last['chain_hash'])) {
            throw new \RuntimeException('Format baris terakhir manifes tidak valid.');
        }
        return (string) $last['chain_hash'];
    }

    /**
     * Segel daftar berkas log ke dalam manifes rantai SHA-256 (append-only dengan LOCK_EX).
     *
     * @param array<int, array{path:string, trust:string}> $targets
     * @param string|null $manifestPath
     * @return array<int, array<string, mixed>>
     */
    public static function sealFiles(array $targets, $manifestPath = null)
    {
        $manifest = $manifestPath ?: self::defaultManifestPath();
        $dir = dirname($manifest);
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
            @chmod($dir, 0700);
        }

        $prevHash = self::lastChainHash($manifest);
        $sealed = [];

        foreach ($targets as $item) {
            $path = (string) $item['path'];
            $trust = isset($item['trust']) ? (string) $item['trust'] : 'app_internal';
            if (!is_file($path) || !is_readable($path)) {
                continue;
            }

            clearstatcache(true, $path);
            $size = (int) filesize($path);
            $mtime = (int) filemtime($path);
            $mode = sprintf('%04o', fileperms($path) & 0777);
            $fileSha256 = self::hashFilePrefix($path, $size);
            if ($fileSha256 === false) {
                continue;
            }

            $ts = gmdate('Y-m-d\TH:i:s\Z');
            $chainHash = self::computeChainHash($prevHash, $ts, $path, $size, $fileSha256);

            $entry = [
                'ts' => $ts,
                'path' => $path,
                'source_trust' => $trust,
                'size' => $size,
                'mtime' => gmdate('Y-m-d\TH:i:s\Z', $mtime),
                'mode' => $mode,
                'file_sha256' => $fileSha256,
                'prev_chain_hash' => $prevHash,
                'chain_hash' => $chainHash,
            ];

            $line = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
            if (file_put_contents($manifest, $line, FILE_APPEND | LOCK_EX) === false) {
                throw new \RuntimeException('Gagal menulis entri ke manifes: ' . $manifest);
            }
            @chmod($manifest, 0600);

            $prevHash = $chainHash;
            $sealed[] = $entry;
        }

        return $sealed;
    }

    /**
     * Hitung SHA-256 tepat $length byte pertama berkas secara streaming (tanpa memuat seluruh berkas ke RAM).
     *
     * @param string $path
     * @param int $length
     * @return string|false
     */
    public static function hashFilePrefix($path, $length)
    {
        $length = (int) $length;
        if ($length < 0) {
            return false;
        }
        $fp = @fopen($path, 'rb');
        if ($fp === false) {
            return false;
        }
        $ctx = hash_init('sha256');
        $remaining = $length;
        while ($remaining > 0 && !feof($fp)) {
            $chunk = fread($fp, min(65536, $remaining));
            if ($chunk === false) {
                fclose($fp);
                return false;
            }
            if ($chunk === '') {
                break;
            }
            hash_update($ctx, $chunk);
            $remaining -= strlen($chunk);
        }
        fclose($fp);
        if ($remaining > 0) {
            return false;
        }
        return hash_final($ctx);
    }

    /**
     * Verifikasi keutuhan seluruh rantai hash pada manifes dan status terkini setiap berkas log.
     *
     * @param string|null $manifestPath
     * @return array<string, mixed>
     */
    public static function verifyManifest($manifestPath = null)
    {
        $manifest = $manifestPath ?: self::defaultManifestPath();
        if (!is_file($manifest)) {
            return [
                'chain_valid' => false,
                'entries' => 0,
                'errors' => ['Berkas manifes tidak ditemukan: ' . $manifest],
                'files' => [],
            ];
        }

        $lines = file($manifest, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false || empty($lines)) {
            return [
                'chain_valid' => false,
                'entries' => 0,
                'errors' => ['Berkas manifes kosong.'],
                'files' => [],
            ];
        }

        $expectedPrev = self::GENESIS;
        $errors = [];
        $latestByPath = [];

        foreach ($lines as $idx => $raw) {
            $lineNo = $idx + 1;
            $entry = json_decode($raw, true);
            if (!is_array($entry)) {
                $errors[] = "Baris {$lineNo}: JSON tidak valid.";
                continue;
            }
            foreach (['ts', 'path', 'size', 'file_sha256', 'prev_chain_hash', 'chain_hash'] as $req) {
                if (!array_key_exists($req, $entry)) {
                    $errors[] = "Baris {$lineNo}: field wajib '{$req}' tidak ada.";
                    continue 2;
                }
            }

            if (!hash_equals($expectedPrev, (string) $entry['prev_chain_hash'])) {
                $errors[] = "Baris {$lineNo}: prev_chain_hash tidak cocok (rantai terputus/dimodifikasi).";
            }

            $recomputed = self::computeChainHash(
                (string) $entry['prev_chain_hash'],
                (string) $entry['ts'],
                (string) $entry['path'],
                (int) $entry['size'],
                (string) $entry['file_sha256']
            );
            if (!hash_equals($recomputed, (string) $entry['chain_hash'])) {
                $errors[] = "Baris {$lineNo}: chain_hash tidak cocok (TAMPERED).";
            }

            $expectedPrev = (string) $entry['chain_hash'];
            $latestByPath[(string) $entry['path']] = $entry;
        }

        $fileStatuses = [];
        foreach ($latestByPath as $path => $entry) {
            if (!is_file($path)) {
                $fileStatuses[$path] = [
                    'status' => 'HILANG',
                    'sealed_size' => (int) $entry['size'],
                    'current_size' => null,
                    'source_trust' => isset($entry['source_trust']) ? $entry['source_trust'] : '-',
                    'chain_hash' => substr((string) $entry['chain_hash'], 0, 16),
                ];
                continue;
            }
            clearstatcache(true, $path);
            $sealedSize = (int) $entry['size'];
            $sealedSha = (string) $entry['file_sha256'];
            $curSize = (int) filesize($path);

            if ($curSize === $sealedSize) {
                $curSha = self::hashFilePrefix($path, $sealedSize);
                $status = ($curSha !== false && hash_equals($sealedSha, $curSha)) ? 'UTUH' : 'DIPOTONG/DIUBAH';
            } elseif ($curSize > $sealedSize) {
                $prefixSha = self::hashFilePrefix($path, $sealedSize);
                $status = ($prefixSha !== false && hash_equals($sealedSha, $prefixSha)) ? 'BERTAMBAH' : 'DIPOTONG/DIUBAH';
            } else {
                $status = 'DIPOTONG/DIUBAH';
            }

            $fileStatuses[$path] = [
                'status' => $status,
                'sealed_size' => (int) $entry['size'],
                'current_size' => $curSize,
                'source_trust' => isset($entry['source_trust']) ? $entry['source_trust'] : '-',
                'chain_hash' => substr((string) $entry['chain_hash'], 0, 16),
            ];
        }

        return [
            'chain_valid' => empty($errors),
            'entries' => count($lines),
            'errors' => $errors,
            'files' => $fileStatuses,
        ];
    }
}
