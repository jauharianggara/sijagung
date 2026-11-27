<?php

namespace common\components;

use Yii;

/**
 * SPBE E.3 — Manajemen kunci kriptografi aplikasi SIJAGUNG.
 *
 * Menyediakan fungsi terpusat untuk:
 * 1. Re-keying function   : rotasi darurat cookieValidationKey & auth_key saat compromised.
 * 2. Key derivation (KDF) : derivasi kunci sesi/sub-kunci via HKDF-SHA256 (RFC 5869)
 *                           dan derivasi berbasis sandi via PBKDF2-SHA256 (RFC 2898).
 * 3. Key update function  : evaluasi crypto period (180 hari) dan pembaruan kunci berkala.
 *
 * Nilai kunci mentah tidak pernah dicetak ke stdout maupun ditulis ke log/metadata;
 * hanya sidik jari (12 karakter awal SHA-256) yang disimpan untuk jejak audit.
 */
class KeyManager
{
    const COOKIE_KEY_LENGTH = 32;
    const CRYPTO_PERIOD_DAYS = 180;
    const WARN_BEFORE_DAYS = 14;

    const REASON_COMPROMISED = 'compromised';
    const REASON_CRYPTO_PERIOD = 'crypto_period';

    /**
     * Hasilkan kunci acak kriptografis (CSPRNG random_bytes via Yii Security).
     */
    public static function generateKey($length = self::COOKIE_KEY_LENGTH)
    {
        return Yii::$app->security->generateRandomString((int) $length);
    }

    /**
     * Sidik jari aman (tanpa membocorkan nilai kunci mentah) untuk log & audit.
     */
    public static function fingerprint($key)
    {
        return 'sha256:' . substr(hash('sha256', (string) $key), 0, 12);
    }

    /**
     * SPBE E.3 (Key Derivation Function — HKDF-SHA256, RFC 5869).
     * Menurunkan sub-kunci sesi/konteks terpisah dari master key tanpa memakai
     * kunci induk secara langsung untuk berbagai tujuan berbeda.
     */
    public static function deriveSessionKey($masterKey, $context, $salt = '', $length = 32)
    {
        if (!is_string($masterKey) || strlen($masterKey) < 16) {
            throw new \InvalidArgumentException('Master key minimal 16 karakter.');
        }
        $info = 'sijagung:' . trim((string) $context);
        return Yii::$app->security->hkdf('sha256', $masterKey, (string) $salt, $info, (int) $length);
    }

    /**
     * SPBE E.3 (Key Derivation Function — PBKDF2-SHA256, RFC 2898).
     * Menurunkan kunci kriptografis dari frasa rahasia dengan salt acak dan iterasi tinggi.
     */
    public static function derivePasswordKey($secret, $salt, $iterations = 100000, $length = 32)
    {
        if (!is_string($secret) || $secret === '') {
            throw new \InvalidArgumentException('Rahasia tidak boleh kosong.');
        }
        if (!is_string($salt) || strlen($salt) < 8) {
            throw new \InvalidArgumentException('Salt minimal 8 byte.');
        }
        return Yii::$app->security->pbkdf2('sha256', $secret, $salt, (int) $iterations, (int) $length);
    }

    /**
     * Path berkas konfigurasi kunci lokal utama (di luar repositori git).
     */
    public static function defaultCookieConfigFile()
    {
        return Yii::getAlias('@backend/config/main-local.php');
    }

    /**
     * Path berkas metadata rotasi (di dalam @console/runtime, di luar repositori git).
     */
    public static function defaultMetadataFile()
    {
        return Yii::getAlias('@console/runtime/key-metadata.json');
    }

    /**
     * Path direktori cadangan sebelum rotasi (di dalam @console/runtime, di luar git).
     */
    public static function defaultBackupDir()
    {
        return Yii::getAlias('@console/runtime/key-backups');
    }

    /**
     * Ekstrak nilai cookieValidationKey dari berkas main-local.php (hanya untuk pemrosesan internal).
     */
    public static function extractCookieValidationKey($configFile)
    {
        if (!is_file($configFile)) {
            return null;
        }
        $content = file_get_contents($configFile);
        if ($content === false) {
            return null;
        }
        if (preg_match('/([\'"])cookieValidationKey\1\s*=>\s*([\'"])([^\'"]*)\2/', $content, $m)) {
            return $m[3];
        }
        return null;
    }

    /**
     * Baca metadata siklus hidup kunci (tanpa rahasia mentah).
     */
    public static function readMetadata($metaFile = null)
    {
        $path = $metaFile ?: self::defaultMetadataFile();
        if (!is_file($path)) {
            return null;
        }
        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Simpan metadata siklus hidup kunci dengan izin terbatas (0600 pada POSIX).
     */
    public static function writeMetadata(array $data, $metaFile = null)
    {
        $path = $metaFile ?: self::defaultMetadataFile();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
        $tmp = $path . '.tmp.' . bin2hex(random_bytes(4));
        if (file_put_contents($tmp, $json, LOCK_EX) === false) {
            throw new \RuntimeException('Gagal menulis berkas metadata sementara.');
        }
        @chmod($tmp, 0600);
        if (!@rename($tmp, $path)) {
            @unlink($tmp);
            throw new \RuntimeException('Gagal memindahkan berkas metadata.');
        }
        @chmod($path, 0600);
    }

    /**
     * SPBE E.3 (Key Update Function) — evaluasi status crypto period cookieValidationKey.
     *
     * @return array ['status' => 'ok'|'warn'|'expired'|'untracked', 'days_remaining' => int|null, ...]
     */
    public static function cryptoPeriodStatus($meta = null, $now = null)
    {
        $nowTs = $now !== null ? (int) $now : time();
        if ($meta === null || empty($meta['rotated_at'])) {
            return [
                'status' => 'untracked',
                'days_remaining' => null,
                'rotated_at' => null,
                'expires_at' => null,
                'crypto_period_days' => self::CRYPTO_PERIOD_DAYS,
            ];
        }

        $periodDays = isset($meta['crypto_period_days']) ? (int) $meta['crypto_period_days'] : self::CRYPTO_PERIOD_DAYS;
        $rotatedTs = strtotime($meta['rotated_at']);
        if ($rotatedTs === false) {
            return [
                'status' => 'untracked',
                'days_remaining' => null,
                'rotated_at' => $meta['rotated_at'],
                'expires_at' => null,
                'crypto_period_days' => $periodDays,
            ];
        }

        $expiresTs = $rotatedTs + ($periodDays * 86400);
        $remaining = (int) floor(($expiresTs - $nowTs) / 86400);

        if ($remaining <= 0) {
            $status = 'expired';
            $remaining = 0;
        } elseif ($remaining <= self::WARN_BEFORE_DAYS) {
            $status = 'warn';
        } else {
            $status = 'ok';
        }

        return [
            'status' => $status,
            'days_remaining' => $remaining,
            'rotated_at' => date('c', $rotatedTs),
            'expires_at' => date('c', $expiresTs),
            'crypto_period_days' => $periodDays,
        ];
    }

    /**
     * SPBE E.3 (Re-keying & Key Update Function) — rotasi cookieValidationKey secara atomik.
     *
     * @param string      $configFile Path berkas main-local.php target
     * @param string      $reason     'compromised' atau 'crypto_period'
     * @param bool        $dryRun     Bila true, hanya simulasi tanpa menulis berkas
     * @param string|null $metaFile   Override path metadata (untuk uji)
     * @param string|null $backupDir  Override direktori cadangan (untuk uji)
     * @return array Ringkasan hasil rotasi (hanya fingerprint, tanpa kunci mentah)
     */
    public static function rotateCookieValidationKey(
        $configFile,
        $reason = self::REASON_COMPROMISED,
        $dryRun = false,
        $metaFile = null,
        $backupDir = null
    ) {
        $allowedReasons = [self::REASON_COMPROMISED, self::REASON_CRYPTO_PERIOD];
        if (!in_array($reason, $allowedReasons, true)) {
            throw new \InvalidArgumentException('Alasan rotasi tidak valid. Gunakan: compromised atau crypto_period.');
        }
        if (!is_file($configFile)) {
            throw new \RuntimeException('Berkas konfigurasi tidak ditemukan: ' . $configFile);
        }

        $content = file_get_contents($configFile);
        if ($content === false) {
            throw new \RuntimeException('Gagal membaca berkas konfigurasi.');
        }

        $oldKey = self::extractCookieValidationKey($configFile);
        if ($oldKey === null) {
            throw new \RuntimeException('Entri cookieValidationKey tidak ditemukan pada berkas konfigurasi.');
        }

        do {
            $newKey = self::generateKey(self::COOKIE_KEY_LENGTH);
        } while ($newKey === $oldKey);

        $replacedCount = 0;
        $updatedContent = preg_replace_callback(
            '/(([\'"])cookieValidationKey\2\s*=>\s*)([\'"])([^\'"]*)\3/',
            function ($m) use ($newKey) {
                return $m[1] . "'" . $newKey . "'";
            },
            $content,
            1,
            $replacedCount
        );

        if ($updatedContent === null || $replacedCount !== 1) {
            throw new \RuntimeException('Gagal mengganti nilai cookieValidationKey secara aman.');
        }

        $nowTs = time();
        $rotatedAt = date('c', $nowTs);
        $expiresAt = date('c', $nowTs + (self::CRYPTO_PERIOD_DAYS * 86400));

        $result = [
            'dry_run' => (bool) $dryRun,
            'target_file' => $configFile,
            'reason' => $reason,
            'old_fingerprint' => self::fingerprint($oldKey),
            'new_fingerprint' => self::fingerprint($newKey),
            'key_length' => strlen($newKey),
            'rotated_at' => $rotatedAt,
            'expires_at' => $expiresAt,
            'backup_file' => null,
        ];

        if ($dryRun) {
            return $result;
        }

        // Validasi struktur token PHP sebelum menimpa berkas target
        $tokens = @token_get_all($updatedContent);
        if (!is_array($tokens) || empty($tokens)) {
            throw new \RuntimeException('Validasi sintaks hasil konfigurasi gagal.');
        }

        // Simpan cadangan sebelum perubahan (izin 0600)
        $bDir = $backupDir ?: self::defaultBackupDir();
        if (!is_dir($bDir)) {
            @mkdir($bDir, 0700, true);
        }
        $backupFile = rtrim($bDir, '/\\') . DIRECTORY_SEPARATOR
            . basename($configFile) . '.' . date('Ymd-His', $nowTs) . '.bak';
        if (file_put_contents($backupFile, $content, LOCK_EX) === false) {
            throw new \RuntimeException('Gagal menyimpan cadangan konfigurasi.');
        }
        @chmod($backupFile, 0600);
        $result['backup_file'] = $backupFile;

        // Tulis atomik ke berkas target
        $tmpFile = $configFile . '.tmp.' . bin2hex(random_bytes(4));
        if (file_put_contents($tmpFile, $updatedContent, LOCK_EX) === false) {
            throw new \RuntimeException('Gagal menulis berkas konfigurasi sementara.');
        }
        @chmod($tmpFile, 0640);
        if (!@rename($tmpFile, $configFile)) {
            @unlink($tmpFile);
            throw new \RuntimeException('Gagal mengganti berkas konfigurasi target.');
        }
        @chmod($configFile, 0640);

        // Verifikasi hasil baca ulang (tanpa mengekspos nilai mentah)
        $verifiedKey = self::extractCookieValidationKey($configFile);
        if ($verifiedKey !== $newKey) {
            throw new \RuntimeException('Verifikasi kunci baru pasca-penulisan gagal.');
        }

        // Catat metadata rotasi (hanya fingerprint)
        $meta = self::readMetadata($metaFile) ?: [];
        $history = isset($meta['history']) && is_array($meta['history']) ? $meta['history'] : [];
        array_unshift($history, [
            'rotated_at' => $rotatedAt,
            'reason' => $reason,
            'old_fingerprint' => $result['old_fingerprint'],
            'new_fingerprint' => $result['new_fingerprint'],
        ]);
        $history = array_slice($history, 0, 20);

        self::writeMetadata([
            'target_file' => $configFile,
            'key_fingerprint' => $result['new_fingerprint'],
            'key_length' => $result['key_length'],
            'rotated_at' => $rotatedAt,
            'crypto_period_days' => self::CRYPTO_PERIOD_DAYS,
            'expires_at' => $expiresAt,
            'last_reason' => $reason,
            'history' => $history,
        ], $metaFile);

        Yii::info(
            sprintf(
                'SPBE E.3 cookieValidationKey rotated (%s): %s -> %s',
                $reason,
                $result['old_fingerprint'],
                $result['new_fingerprint']
            ),
            'security.key'
        );

        return $result;
    }

    /**
     * SPBE E.3 (Re-keying auth_key) — rotasi auth_key akun & pencabutan sesi terkait.
     * Menerima instance common\models\User maupun backend\models\User.
     */
    public static function rotateUserAuthKey($user, $revokeSessions = true, $keepCurrentSession = false)
    {
        if (!is_object($user) || !method_exists($user, 'generateAuthKey')) {
            throw new \InvalidArgumentException('Objek user tidak memiliki generateAuthKey().');
        }

        $oldFp = self::fingerprint((string) $user->auth_key);
        $user->generateAuthKey();
        if (!$user->save(false, ['auth_key'])) {
            throw new \RuntimeException('Gagal menyimpan auth_key baru untuk user #' . $user->id);
        }

        $revoked = 0;
        if ($revokeSessions && class_exists(SessionRegistry::class)) {
            if ($keepCurrentSession) {
                $revoked = SessionRegistry::rotateCurrentAndDestroyOthers($user->id);
            } else {
                $revoked = SessionRegistry::destroyAllForUser($user->id);
            }
        }

        return [
            'user_id' => (int) $user->id,
            'old_fingerprint' => $oldFp,
            'new_fingerprint' => self::fingerprint((string) $user->auth_key),
            'sessions_revoked' => (int) $revoked,
        ];
    }
}
