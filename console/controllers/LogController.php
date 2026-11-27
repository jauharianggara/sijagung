<?php
/**
 * SPBE F.4 — CLI status cakupan log (read-only).
 *
 * Pemakaian:
 *   php yii log/status
 *
 * Menampilkan status hidup/mati, ukuran, izin, dan waktu perubahan seluruh berkas
 * log pada lingkungan masing-masing (dev Windows: audit.log & app.log; server Linux:
 * ditambah access/error log nginx, php-fpm, syslog, auth.log), status layanan
 * (nginx, php-fpm-83, mysqld, rsyslog), jumlah baris security_alert, serta ringkasan
 * kategori kejadian terakhir di audit.log — tanpa mencetak isi rahasia apa pun.
 */
namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\helpers\Console;

class LogController extends Controller
{
    public $defaultAction = 'status';

    public function actionStatus()
    {
        $isLinux = DIRECTORY_SEPARATOR === '/';
        $this->stdout('STATUS LOG — SPBE F.4 (' . ($isLinux ? 'server Linux' : 'dev Windows') . ")\n", Console::BOLD);
        $this->stdout(str_repeat('-', 104) . "\n");
        $this->stdout(sprintf("%-30s %-10s %11s  %-5s  %s\n", 'BERKAS', 'STATUS', 'UKURAN', 'MODE', 'DIUBAH (WIB)'));
        $this->stdout(str_repeat('-', 104) . "\n");

        $rows = [
            ['audit.log (audit terpadu)', Yii::getAlias('@backend/runtime/logs/audit.log')],
            ['app.log (kesalahan aplikasi)', Yii::getAlias('@backend/runtime/logs/app.log')],
        ];
        if ($isLinux) {
            $rows[] = ['access log nginx (sijagung)', '/www/wwwlogs/sijagung.synergyinfinity.id.log'];
            $rows[] = ['error log nginx (sijagung)', '/www/wwwlogs/sijagung.synergyinfinity.id.error.log'];
            $rows[] = ['php-fpm 8.3 log', '/www/server/php/83/var/log/php-fpm.log'];
            $rows[] = ['syslog (log sistem)', '/var/log/syslog'];
            $rows[] = ['auth.log (otentikasi OS)', '/var/log/auth.log'];
        }
        foreach ($rows as $row) {
            $this->stdout($this->fileRow($row[0], $row[1]));
        }

        $this->stdout("\nLayanan:\n");
        if ($isLinux) {
            foreach (['nginx', 'php-fpm-83', 'mysqld', 'rsyslog'] as $svc) {
                $this->stdout(sprintf("  %-12s %s\n", $svc, $this->serviceStatus($svc)));
            }
        } else {
            $this->stdout("  (layanan systemd hanya dicek di server Linux; dev Windows: Apache/nginx lokal di luar cakupan CLI ini)\n");
        }

        $this->stdout("\nsecurity_alert:\n");
        try {
            $n = (int) Yii::$app->db->createCommand('SELECT COUNT(*) FROM {{%security_alert}}')->queryScalar();
            $this->stdout(sprintf("  tabel security_alert: %d baris\n", $n));
        } catch (\Throwable $e) {
            $this->stdout('  tabel security_alert: tidak terbaca (' . $e->getMessage() . ")\n");
        }

        $this->stdout("\nRingkasan kejadian terakhir di audit.log:\n");
        foreach ($this->auditEventSummary(Yii::getAlias('@backend/runtime/logs/audit.log')) as $line) {
            $this->stdout('  ' . $line . "\n");
        }

        return self::EXIT_CODE_NORMAL;
    }

    private function fileRow($label, $path)
    {
        if (!is_file($path)) {
            return sprintf("%-30s %-10s %11s  %-5s  %s\n", $label, 'TIDAK ADA', '-', '-', $path);
        }
        $mtime = @filemtime($path);
        $aktif = $mtime !== false && (time() - $mtime) <= 86400;
        $size = @filesize($path);
        $human = $this->humanSize($size);
        $perms = substr(sprintf('%o', @fileperms($path) & 0777), -4);
        $when = $mtime ? (new \DateTime('@' . $mtime))->setTimezone(new \DateTimeZone('Asia/Jakarta'))->format('Y-m-d H:i:s') : '-';
        return sprintf("%-30s %-10s %11s  %-5s  %s\n", $label, $aktif ? 'AKTIF' : 'ADA', $human, $perms, $when);
    }

    private function serviceStatus($svc)
    {
        $out = @exec('systemctl is-active ' . escapeshellarg($svc) . ' 2>/dev/null', $lines, $code);
        $out = trim((string) $out);
        if ($out === '') {
            return 'tidak diketahui';
        }
        return $out;
    }

    private function humanSize($bytes)
    {
        if ($bytes === false || $bytes === null) {
            return '-';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $v = (float) $bytes;
        while ($v >= 1024 && $i < count($units) - 1) {
            $v /= 1024;
            $i++;
        }
        return sprintf($i === 0 ? '%.0f %s' : '%.1f %s', $v, $units[$i]);
    }

    /** Kembalikan daftar baris ringkasan "event xN" dari ekor audit.log (tanpa isi konteks). */
    private function auditEventSummary($path)
    {
        if (!is_file($path)) {
            return ['(audit.log belum ada — belum ada kejadian tercatat)'];
        }
        $size = @filesize($path);
        if (!$size) {
            return ['(audit.log kosong)'];
        }
        $tail = $size > 262144 ? $this->tailBytes($path, 262144) : (string) @file_get_contents($path);
        if (!preg_match_all('/"event":"([^"]+)"/', $tail, $m) || empty($m[1])) {
            return ['(tidak ada kejadian dikenali di ekor audit.log)'];
        }
        $counts = array_count_values($m[1]);
        arsort($counts);
        $out = [];
        $i = 0;
        foreach ($counts as $event => $n) {
            $out[] = sprintf('%-34s x%d', $event, $n);
            if (++$i >= 15) {
                $out[] = '… (dipotong; ekor 256 KB terakhir)';
                break;
            }
        }
        return $out;
    }

    private function tailBytes($path, $bytes)
    {
        $fh = @fopen($path, 'rb');
        if ($fh === false) {
            return '';
        }
        @fseek($fh, -$bytes, SEEK_END);
        $data = (string) stream_get_contents($fh);
        fclose($fh);
        $nl = strpos($data, "\n");
        return $nl === false ? $data : substr($data, $nl + 1);
    }
}
