<?php

namespace common\components;

use Yii;
use Throwable;

/**
 * SPBE C.2 — pencatat kejadian keamanan (mis. lockout akun) ke tabel
 * `security_alert` + log warning aplikasi.
 *
 * Dipakai dari konteks web (LoginForm) maupun konsol; konteks konsol tidak
 * memiliki IP/HTTP user agent sehingga kolom tersebut dibiarkan NULL.
 */
class SecurityAlert
{
    /**
     * Catat satu kejadian keamanan.
     *
     * @param string $jenis    jenis kejadian, mis. 'lockout'
     * @param string|null $username nama akun yang terkait
     * @param string|null $detail     keterangan singkat
     * @return bool apakah baris berhasil disimpan (log warning tetap ditulis)
     */
    public static function record($jenis, $username = null, $detail = null)
    {
        $request = Yii::$app->request;
        $ip = $request !== null && method_exists($request, 'getUserIP') ? $request->getUserIP() : null;
        $userAgent = $request !== null && method_exists($request, 'getUserAgent') ? $request->getUserAgent() : null;

        $saved = false;
        try {
            $saved = (bool) Yii::$app->db->createCommand()->insert('security_alert', [
                'jenis' => (string) $jenis,
                'username' => $username !== null ? mb_substr((string) $username, 0, 64) : null,
                'ip_address' => $ip !== null ? mb_substr((string) $ip, 0, 45) : null,
                'user_agent' => $userAgent !== null ? mb_substr((string) $userAgent, 0, 255) : null,
                'detail' => $detail !== null ? mb_substr((string) $detail, 0, 255) : null,
                'created_at' => date('Y-m-d H:i:s'),
            ])->execute();
        } catch (Throwable $e) {
            // Kejadian keamanan tidak boleh menggagalkan alur utama (login).
            Yii::warning('SPBE-SEC: gagal menyimpan alert: ' . $e->getMessage(), __METHOD__);
        }

        Yii::warning("SPBE-SEC: $jenis user=$username ip=" . ($ip === null ? '-' : $ip) . ' detail=' . ($detail === null ? '-' : $detail), __METHOD__);

        // SPBE C.2 (23 Nov) — notifikasi realtime ke Gmail admin via SMTP lokal
        self::kirimEmail($jenis, $username, $detail, $ip);

        return $saved;
    }

    /**
     * Kirim email notifikasi alert via SMTP localhost:25 (postfix, DKIM+SPF
     * d=synergyinfinity.id). Throttle 1 email per jenis per 5 menit agar
     * serangan massal tidak membanjiri inbox. Kegagalan kirim diabaikan.
     */
    private static function kirimEmail($jenis, $username, $detail, $ip)
    {
        try {
            $throttleFile = Yii::getAlias('@runtime') . '/alert_mail_throttle.json';
            $state = is_file($throttleFile) ? json_decode((string) file_get_contents($throttleFile), true) : [];
            $state = is_array($state) ? $state : [];
            $now = time();
            if (isset($state[$jenis]) && ($now - (int) $state[$jenis]) < 300) {
                return; // throttle: sudah mengirim untuk jenis ini dalam 5 menit terakhir
            }

            $toEmail = Yii::$app->params['adminEmail'] ?? 'jauhari.anggara@gmail.com';
            $subj = '[SIJAGUNG-SEC] ' . $jenis . ($username !== null ? ' — ' . $username : '');
            $body = "Alert keamanan SIJAGUNG2026\n"
                . 'Jenis   : ' . $jenis . "\n"
                . 'Akun    : ' . ($username !== null ? $username : '-') . "\n"
                . 'IP      : ' . ($ip !== null ? $ip : '-') . "\n"
                . 'Detail  : ' . ($detail !== null ? $detail : '-') . "\n"
                . 'Waktu   : ' . date('Y-m-d H:i:s') . "\n"
                . "\nDashboard: https://sijagung.synergyinfinity.id/site/security-alerts\n";
            $msg = 'From: noreply@synergyinfinity.id' . "\r\n"
                . 'To: ' . $toEmail . "\r\n"
                . 'Subject: =?UTF-8?B?' . base64_encode($subj) . "?=\r\n"
                . 'Date: ' . date('r') . "\r\n"
                . "MIME-Version: 1.0\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($body));

            $fp = @fsockopen('127.0.0.1', 25, $errno, $errstr, 10);
            if (!$fp) {
                return;
            }
            $baca = function () use ($fp) {
                $data = '';
                while (($line = fgets($fp, 512)) !== false) {
                    $data .= $line;
                    if (isset($line[3]) && $line[3] === ' ') break;
                }
                return $data;
            };
            $baca();                                              // 220
            fwrite($fp, "EHLO sijagung.synergyinfinity.id\r\n"); $baca();
            fwrite($fp, "MAIL FROM:<noreply@synergyinfinity.id>\r\n"); $baca();
            fwrite($fp, 'RCPT TO:<' . $toEmail . ">\r\n"); $baca();
            fwrite($fp, "DATA\r\n");
            if (strpos($baca(), '354') === false) { fclose($fp); return; }
            fwrite($fp, $msg . "\r\n.\r\n"); $baca();
            fwrite($fp, "QUIT\r\n"); fclose($fp);

            $state[$jenis] = $now;
            @file_put_contents($throttleFile, json_encode($state));
        } catch (Throwable $e) {
            Yii::warning('SPBE-SEC: gagal kirim email alert: ' . $e->getMessage(), __METHOD__);
        }
    }
}
