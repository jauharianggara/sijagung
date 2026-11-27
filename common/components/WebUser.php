<?php

namespace common\components;

use Yii;
use yii\web\IdentityInterface;
use yii\web\InvalidValueException;

/**
 * SPBE B.7 — User component dengan identity cookie terikat perangkat.
 *
 * Cookie auto-login menyimpan session id perangkat sebagai elemen ke-4.
 * Saat auto-login, token diperiksa terhadap tabel user_device_session:
 * perangkat yang sesinya sudah diakhiri (barisnya dihapus) tidak dapat
 * bangkit kembali melalui cookie. Cookie lama (3 elemen) otomatis
 * dibatalkan — pengguna login ulang satu kali.
 */
class WebUser extends \yii\web\User
{
    protected function sendIdentityCookie($identity, $duration)
    {
        $cookie = Yii::createObject(array_merge($this->identityCookie, [
            'class' => 'yii\web\Cookie',
            'value' => json_encode([
                $identity->getId(),
                $identity->getAuthKey(),
                $duration,
                session_id(),
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'expire' => time() + $duration,
        ]));
        Yii::$app->getResponse()->getCookies()->add($cookie);
    }

    protected function getIdentityAndDurationFromCookie()
    {
        $value = Yii::$app->getRequest()->getCookies()->getValue($this->identityCookie['name']);
        if ($value === null) {
            return null;
        }
        $data = json_decode($value, true);
        if (is_array($data) && count($data) === 4) {
            list($id, $authKey, $duration, $deviceToken) = $data;
            $class = $this->identityClass;
            $identity = $class::findIdentity($id);
            if ($identity !== null) {
                if (!$identity instanceof IdentityInterface) {
                    throw new InvalidValueException("$class::findIdentity() must return an object implementing IdentityInterface.");
                } elseif (!$identity->validateAuthKey($authKey)) {
                    $ip = Yii::$app->getRequest()->getUserIP();
                    // SPBE F.3 — hanya panjang authKey yang dicatat, tidak nilai mentahnya
                    Yii::warning("Invalid cookie auth key attempted for user '$id' from $ip (masked, len=" . strlen((string) $authKey) . ")", __METHOD__);
                    // SPBE F.4 — audit: kuki auth key tidak sah (tanpa nilai kuki)
                    AuditLogger::record('session.invalid_cookie_key', ['target_user_id' => $id], 'warning');
                } elseif (SessionRegistry::deviceTokenValid($id, $deviceToken)) {
                    return ['identity' => $identity, 'duration' => $duration];
                }
            }
        }
        $this->removeIdentityCookie();

        return null;
    }

    protected function loginByCookie()
    {
        parent::loginByCookie();
        if (!$this->getIsGuest()) {
            // sesi sudah regenerasi oleh switchIdentity — daftarkan ulang perangkat
            SessionRegistry::register($this->getId());
        }
    }
}
