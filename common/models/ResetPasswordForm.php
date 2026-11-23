<?php

namespace common\models;

use Yii;
use yii\base\Model;
use common\components\SessionRegistry;

/**
 * SPBE A.5 — form kata sandi baru dari tautan reset.
 * Aturan kekuatan sandi mengikuti SPBE A.3.
 */
class ResetPasswordForm extends Model
{
    public $password;
    public $password_confirm;

    /**
     * @var User|null
     */
    private $_user;
    private $_invalid = false;

    const TOKEN_LIFETIME = 3600;

    public function __construct($token, $config = [])
    {
        $this->_user = User::findByPasswordResetToken($token);
        if ($this->_user === null
            || empty($this->_user->password_reset_token_created_at)
            || (time() - (int) $this->_user->password_reset_token_created_at) > self::TOKEN_LIFETIME) {
            $this->_user = null;
            $this->_invalid = true;
        }
        parent::__construct($config);
    }

    public function attributeLabels()
    {
        return [
            'password' => 'Kata Sandi Baru',
            'password_confirm' => 'Ulangi Kata Sandi',
        ];
    }

    public function rules()
    {
        return [
            [['password', 'password_confirm'], 'required', 'message' => '{attribute} wajib diisi.'],
            ['password', 'string', 'min' => 8, 'tooShort' => 'Sandi minimal 8 karakter.'],
            ['password', 'match', 'pattern' => '/[a-z]/', 'message' => 'Sandi harus mengandung huruf kecil.'],
            ['password', 'match', 'pattern' => '/[A-Z]/', 'message' => 'Sandi harus mengandung huruf kapital.'],
            ['password', 'match', 'pattern' => '/[0-9]/', 'message' => 'Sandi harus mengandung angka.'],
            ['password', 'match', 'pattern' => '/[^a-zA-Z0-9]/', 'message' => 'Sandi harus mengandung simbol.'],
            ['password_confirm', 'compare', 'compareAttribute' => 'password', 'message' => 'Konfirmasi kata sandi tidak sama.'],
        ];
    }

    public function isValid()
    {
        return !$this->_invalid;
    }

    /**
     * Reset kata sandi, kosongkan token, reset lockout, dan
     * keluarkan semua perangkat (SPBE B.7).
     */
    public function reset()
    {
        $user = $this->_user;
        if ($user === null) {
            return false;
        }

        // SPBE A.3 — larang 3 sandi terakhir
        if (\common\components\PasswordPolicy::cocokRiwayat($user->id, $this->password, $user->password_hash)) {
            $this->addError('password', 'Kata sandi baru tidak boleh sama dengan 3 kata sandi terakhir Anda.');
            return false;
        }

        $oldHash = $user->password_hash;
        $user->setPassword($this->password);
        $user->password_reset_token = null;
        $user->generateAuthKey(); // SPBE T15 — rotasi auth_key: token API lama mati setelah reset
        $user->password_reset_token_created_at = null;
        $user->failed_attempts = 0;
        $user->locked_until = null;

        SessionRegistry::destroyAllForUser($user->id);

        $ok = $user->save(false, [
            'password_hash',
            'password_reset_token',
            'password_reset_token_created_at',
            'auth_key',
            'failed_attempts',
            'locked_until',
        ]);
        if ($ok) {
            \common\components\PasswordPolicy::catatGanti($user->id, $oldHash);
        }
        return $ok;
    }
}
