<?php

namespace common\components;

use Yii;
use yii\db\Query;

/**
 * SPBE A.3 — kebijakan umur & riwayat kata sandi.
 * - Umur sandi maksimum 180 hari (dihitung dari password_changed_at).
 * - Sisa ≤ 7 hari (H-7): popup peringatan sekali per sesi (flag session), tanpa email.
 * - Umur habis: semua halaman dipaksa ke halaman ubah kata sandi.
 * - Kata sandi baru tidak boleh sama dengan 3 kata sandi terakhir (riwayat hash bcrypt,
 *   dibandingkan dengan password_verify).
 */
class PasswordPolicy
{
    const UMUR_MAKS_HARI = 180;
    const PERINGATAN_HARI = 7;
    const RIWAYAT_MAKS = 3;

    /** Rute (pathInfo) yang tetap boleh diakses saat sandi kedaluwarsa. */
    public static $allowedPaths = [
        'site/ubah-password',
        'site/logout',
        'site/captcha',
        'debug',
    ];

    /** Rute tujuan paksa ubah kata sandi. */
    public static $targetRoute = ['/site/ubah-password', 'forced' => '1'];

    /**
     * @return array ['status' => 'ok'|'warn'|'expired', 'sisa' => int]
     */
    public static function statusUmur($passwordChangedAt)
    {
        if (empty($passwordChangedAt)) {
            return ['status' => 'expired', 'sisa' => 0];
        }
        $umur = (int) floor((time() - strtotime($passwordChangedAt)) / 86400);
        if ($umur >= self::UMUR_MAKS_HARI) {
            return ['status' => 'expired', 'sisa' => 0];
        }
        $sisa = self::UMUR_MAKS_HARI - $umur;
        return ['status' => $sisa <= self::PERINGATAN_HARI ? 'warn' : 'ok', 'sisa' => $sisa];
    }

    /**
     * Tax paksa + penanda popup H-7. Dipanggil dari 'on beforeRequest'.
     */
    public static function enforce()
    {
        $app = Yii::$app;
        if ($app->user->getIsGuest()) {
            return;
        }
        $st = self::statusUmur($app->user->identity->password_changed_at ?? null);
        if ($st['status'] === 'warn' && !$app->session->has('password_warn')) {
            $app->session->set('password_warn', $st['sisa']);
        }
        if ($st['status'] !== 'expired') {
            return;
        }
        $path = strtolower(trim((string) $app->request->getPathInfo(), '/'));
        foreach (self::$allowedPaths as $allowed) {
            if ($path === $allowed || strpos($path . '/', $allowed . '/') === 0) {
                return;
            }
        }
        Yii::warning('Kata sandi kedaluwarsa — paksa ubah untuk user #' . $app->user->id, 'password-policy');
        $app->response->redirect($app->urlManager->createUrl(self::$targetRoute))->send();
        $app->end();
    }

    /**
     * TRUE bila $plainPassword sama (password_verify) dengan salah satu
     * RIWAYAT_MAKS kata sandi terakhir user.
     */
    public static function cocokRiwayat($userId, $plainPassword, $currentHash = null)
    {
        if ($plainPassword === '' || $plainPassword === null) {
            return false;
        }
        // sandi baru tidak boleh sama dengan sandi SAAT INI
        if (!empty($currentHash) && password_verify($plainPassword, $currentHash)) {
            return true;
        }
        $hashes = (new Query())
            ->select('password_hash')
            ->from('{{%password_history}}')
            ->where(['user_id' => $userId])
            ->orderBy(['id' => SORT_DESC])
            ->limit(self::RIWAYAT_MAKS)
            ->column();
        foreach ($hashes as $hash) {
            if (password_verify($plainPassword, $hash)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Catat hash LAMA ke riwayat + tandai waktu ganti terakhir.
     * Panggil SETELAH sandi baru tersimpan.
     */
    public static function catatGanti($userId, $hashLama)
    {
        if (!empty($hashLama)) {
            Yii::$app->db->createCommand()->insert('{{%password_history}}', [
                'user_id' => $userId,
                'password_hash' => $hashLama,
                'created_at' => date('Y-m-d H:i:s'),
            ])->execute();
        }
        Yii::$app->db->createCommand()
            ->update('{{%user}}', ['password_changed_at' => date('Y-m-d H:i:s')], ['id' => $userId])
            ->execute();
    }

    const SANDI_MIN = 8;
    const SANDI_MAKS = 72; // batas byte bcrypt — >72 byte terpotong diam-diam
    const PESAN_SANDI = 'Password minimal 8 karakter dan mengandung huruf kecil, huruf kapital, angka, serta simbol.';

    /** Validasi SPBE A.3. @return string|null pesan error, atau null bila lolos */
    public static function validateSandi($password)
    {
        $password = (string) $password;
        if (strlen($password) < self::SANDI_MIN || strlen($password) > self::SANDI_MAKS
            || !preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password)
            || !preg_match('/\d/', $password) || !preg_match('/[^a-zA-Z0-9]/', $password)) {
            return self::PESAN_SANDI;
        }
        return null;
    }

    /** Sandi acak lolos kebijakan A.3 (sandi awal/sementara); Fisher–Yates dengan random_int. */
    public static function generate($length = 14)
    {
        $length = max(self::SANDI_MIN, min(self::SANDI_MAKS, (int) $length));
        $sets = ['abcdefghijklmnopqrstuvwxyz', 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', '0123456789', '!@#$%^&*()-_+='];
        $chars = [];
        foreach ($sets as $set) {
            $chars[] = $set[random_int(0, strlen($set) - 1)];
        }
        $pool = implode('', $sets);
        for ($i = count($chars); $i < $length; $i++) {
            $chars[] = $pool[random_int(0, strlen($pool) - 1)];
        }
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }
        return implode('', $chars);
    }

}
