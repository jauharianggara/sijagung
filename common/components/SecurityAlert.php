<?php
namespace common\components;

use Yii;

/**
 * SPBE C.2 — pencatat aktivitas keamanan mencurigakan.
 *
 * Setiap kejadian (mis. lockout akun karena 5x gagal login) dicatat ke
 * tabel security_alert dan log warning aplikasi untuk ditinjau admin.
 */
class SecurityAlert
{
    /**
     * Catat satu kejadian keamanan.
     *
     * @param string $jenis    jenis kejadian, mis. 'lockout'
     * @param string $username username yang terlibat (boleh null)
     * @param string $detail   keterangan singkat kejadian
     */
    public static function record($jenis, $username, $detail)
    {
        $request = Yii::$app->request;
        $ip = $request instanceof \yii\web\Request ? $request->getUserIP() : null;
        $userAgent = $request instanceof \yii\web\Request ? (string) $request->getUserAgent() : null;
        $username = $username !== null ? (string) $username : null;

        Yii::$app->db->createCommand()->insert('{{%security_alert}}', [
            'jenis' => (string) $jenis,
            'username' => $username,
            'ip_address' => $ip,
            'user_agent' => mb_substr($userAgent, 0, 255, 'UTF-8'),
            'detail' => mb_substr((string) $detail, 0, 255, 'UTF-8'),
            'created_at' => date('Y-m-d H:i:s'),
        ])->execute();

        Yii::warning("SPBE-SEC: {$jenis} user={$username} ip={$ip} detail={$detail}", __METHOD__);
    }
}
