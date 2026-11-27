<?php
namespace common\models;

use Yii;
use yii\base\Model;

/**
 * Login form
 */
class LoginForm extends Model
{
    const MAX_ATTEMPTS = 5;
    const LOCK_MINUTES = 15;

    public $username;
    public $password;
    public $rememberMe = false;
    public $recaptchaToken;

    private $_user;
    /** @var bool token reCAPTCHA sekali pakai — cegah verifikasi ganda validate()+login() */
    private $_rcVerified = false;


    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            // username and password are both required
            [['username', 'password'], 'required'],
            // rememberMe must be a boolean value
            ['rememberMe', 'boolean'],
            // password is validated by validatePassword()
            ['password', 'validatePassword'],
            // reCAPTCHA v3 diverifikasi ke server Google (SPBE A.1)
            ['recaptchaToken', 'validateRecaptcha', 'skipOnEmpty' => false],
        ];
    }

    /**
     * Verifikasi token reCAPTCHA v3 ke server Google (SPBE A.1).
     *
     * @param string $attribute
     * @param array $params
     */
    public function validateRecaptcha($attribute, $params)
    {
        if ($this->_rcVerified) { return; } // sudah diverifikasi — jangan konsumsi token 2x
        $this->_rcVerified = true;
        $token = $this->$attribute ?: (string)Yii::$app->request->post('g-recaptcha-response');
        if ($token === '') {
            // SPBE F.4 — audit: reCAPTCHA gagal (token kosong)
            \common\components\AuditLogger::record('auth.recaptcha_failed', ['username' => (string) $this->username], 'warning');
            $this->addError($attribute, 'Verifikasi reCAPTCHA gagal. Muat ulang halaman lalu coba lagi.');
            return;
        }
        $secret = Yii::$app->params['recaptchaV3']['secret'] ?? '';
        $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['secret' => $secret, 'response' => $token]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
        ]);
        $body = curl_exec($ch);
        curl_close($ch);
        $result = json_decode((string)$body, true);
        if (empty($result['success'])) {
            // SPBE F.4 — audit: reCAPTCHA ditolak Google siteverify
            \common\components\AuditLogger::record('auth.recaptcha_failed', ['username' => (string) $this->username], 'warning');
            $this->addError($attribute, 'Verifikasi reCAPTCHA gagal. Coba lagi.');
        }
    }

    /**
     * Validates the password.
     * This method serves as the inline validation for password.
     *
     * @param string $attribute the attribute currently being validated
     * @param array $params the additional name-value pairs given in the rule
     */
    public function validatePassword($attribute, $params)
    {
        if (!$this->hasErrors()) {
            $user = $this->getUser();
            if (!$user) {
                // SPBE F.4 — audit: login gagal, username tidak ditemukan
                \common\components\AuditLogger::record('auth.login_failed', ['username' => (string) $this->username, 'reason' => 'user_not_found'], 'warning');
                $this->addError($attribute, 'Username atau sandi salah.');
                return;
            }

            // Cek lockout hanya jika user ada
            if ($user->locked_until !== null && strtotime($user->locked_until) > time()) {
                // SPBE F.4 — audit: login ditolak, akun sedang terkunci
                \common\components\AuditLogger::record('auth.login_failed', ['username' => (string) $this->username, 'reason' => 'account_locked'], 'warning');
                $this->addError($attribute, 'Akun terkunci sampai ' . date('H:i', strtotime($user->locked_until)) . '. Silakan coba lagi setelah itu.');
                return;
            }

            if (!$user->validatePassword($this->password)) {
                $user->failed_attempts = (int) $user->failed_attempts + 1;
                if ($user->failed_attempts >= self::MAX_ATTEMPTS) {
                    // SPBE F.4 — audit: sandi salah ke-5 = pemicu lockout
                    \common\components\AuditLogger::record('auth.login_failed', ['username' => (string) $this->username, 'reason' => 'wrong_password_lockout', 'attempt' => (int) $user->failed_attempts], 'warning');
                    $user->locked_until = date('Y-m-d H:i:s', time() + self::LOCK_MINUTES * 60);
                    $user->failed_attempts = 0;
                    // SPBE C.2 — catat lockout sebagai aktivitas mencurigakan
                    \common\components\SecurityAlert::record(
                        'lockout',
                        $this->username,
                        '5x gagal, kunci ' . self::LOCK_MINUTES . ' menit'
                    );
                    $this->addError($attribute, 'Akun terkunci 15 menit karena terlalu banyak percobaan gagal.');
                } else {
                    // SPBE F.4 — audit: sandi salah ke-N (1..4; ke-5 = pemicu lockout di atas)
                    \common\components\AuditLogger::record('auth.login_failed', ['username' => (string) $this->username, 'reason' => 'wrong_password', 'attempt' => (int) $user->failed_attempts], 'warning');
                    $this->addError($attribute, 'Username atau sandi salah. Sisa percobaan: ' . (self::MAX_ATTEMPTS - $user->failed_attempts) . '.');
                }
                $user->save(false, ['failed_attempts', 'locked_until']);
                return;
            }

            // Sandi benar: reset penghitung gagal
            if ($user->failed_attempts != 0 || $user->locked_until !== null) {
                $user->failed_attempts = 0;
                $user->locked_until = null;
                $user->save(false, ['failed_attempts', 'locked_until']);
            }
        }
    }

    /**
     * Logs in a user using the provided username and password.
     *
     * @return bool whether the user is logged in successfully
     */
    public function login()
    {
        if ($this->validate()) {
            $ok = Yii::$app->user->login($this->getUser(), $this->rememberMe ? 3600 * 24 * 7 : 0);
            if ($ok) {
                // SPBE B.7 — daftarkan sesi perangkat (session id sudah regenerasi)
                \common\components\SessionRegistry::register($this->getUser()->id);
                // SPBE F.4 — audit: login berhasil
                \common\components\AuditLogger::record('auth.login_success', ['user_id' => (int) $this->getUser()->id, 'remember_me' => (bool) $this->rememberMe], 'info');
            }

            return $ok;
        } else {
            return false;
        }
    }

    /**
     * SPBE B.7 — kembalikan daftar sesi perangkat lain bila batas
     * perangkat tercapai (maks 2); kosong jika masih ada slot.
     */
    public function overDeviceLimit(): array
    {
        $user = User::findByUsername($this->username);
        if (!$user) {
            return [];
        }
        \common\components\SessionRegistry::prune($user->id);
        $others = \common\components\SessionRegistry::others($user->id);

        return count($others) >= \common\components\SessionRegistry::MAX_DEVICES ? $others : [];
    }

    /**
     * Finds user by [[username]]
     *
     * @return User|null
     */
    protected function getUser()
    {
        if ($this->_user === null) {
            $this->_user = User::findByUsername($this->username);
        }

        return $this->_user;
    }
}
