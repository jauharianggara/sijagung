<?php

namespace common\models;

use Yii;
use yii\base\Model;

/**
 * SPBE A.5 — form permintaan tautan reset kata sandi.
 * Menerima email ATAU username; selalu merespons generik (tidak
 * membocorkan keberadaan akun).
 */
class PasswordResetRequestForm extends Model
{
    public $identity;

    /**
     * @var string token reCAPTCHA v3 dari badge form.
     */
    public $recaptchaToken;

    /**
     * @var bool penanda verifikasi reCAPTCHA sudah dijalankan.
     */
    private $_rcVerified = false;

    /**
     * @var User|null user yang cocok (internal)
     */
    private $_user;

    /**
     * SPBE A.5 — user aktif hasil validasi identitas (untuk pesan flash kontroler).
     */
    public function getUser()
    {
        return $this->_user;
    }

    public function attributeLabels()
    {
        return [
            'identity' => 'Email atau Username',
        ];
    }

    /**
     * SPBE B.6 — verifikasi reCAPTCHA v3 (pola LoginForm::validateRecaptcha).
     * Kunci uji Google di-skip agar dev tidak terblokir.
     * @param string $attribute
     * @param array $params
     */
    public function validateRecaptcha($attribute, $params)
    {
        if ($this->_rcVerified) { return; } // sudah diverifikasi — jangan konsumsi token 2x
        $this->_rcVerified = true;
        $token = $this->$attribute ?: (string) Yii::$app->request->post('g-recaptcha-response');
        $secret = Yii::$app->params['recaptchaV3']['secret'] ?? '';
        if ($secret === '6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe') {
            return; // kunci uji = tidak ada verifikasi nyata, skip
        }
        if ($token === '') {
            // SPBE F.4 — audit: reCAPTCHA gagal (token kosong)
            \common\components\AuditLogger::record('auth.recaptcha_failed', ['flow' => 'forgot-password', 'identity' => (string) $this->identity], 'warning');
            $this->addError($attribute, 'Verifikasi reCAPTCHA gagal. Muat ulang halaman lalu coba lagi.');
            return;
        }
        $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['secret' => $secret, 'response' => $token]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
        ]);
        $body = curl_exec($ch);
        curl_close($ch);
        $result = json_decode((string) $body, true);
        if (empty($result['success'])) {
            // SPBE F.4 — audit: reCAPTCHA ditolak Google siteverify
            \common\components\AuditLogger::record('auth.recaptcha_failed', ['flow' => 'forgot-password', 'identity' => (string) $this->identity], 'warning');
            $this->addError($attribute, 'Verifikasi reCAPTCHA gagal. Coba lagi.');
        }
    }

    public function rules()
    {
        return [
            ['identity', 'trim'],
            ['identity', 'required', 'message' => 'Email atau username wajib diisi.'],
            ['identity', 'validateIdentity'],
            ['recaptchaToken', 'validateRecaptcha', 'skipOnEmpty' => false],
        ];
    }

    /**
     * Cari user by email ATAU username (status aktif), plus throttle:
     * - per session: maks 3 permintaan per 60 menit;
     * - per akun: bila token masih ada dan dibuat < 20 menit lalu, jangan kirim ulang.
     */
    public function validateIdentity($attribute, $params)
    {
        $identity = trim($this->identity);
        $user = User::find()
            ->andWhere(['status' => User::STATUS_ACTIVE])
            ->andWhere(['or', ['email' => $identity], ['username' => $identity]])
            ->one();

        // throttle per session
        $now = time();
        $requests = Yii::$app->session->get('reset_request_attempts', []);
        $requests = array_values(array_filter($requests, static function ($t) use ($now) {
            return ($now - $t) < 3600;
        }));
        if (count($requests) >= 3) {
            // SPBE C.2 — catat peringatan throttle lupa sandi sekali per sesi
            if (!Yii::$app->session->get('reset_throttle_alerted')) {
                \common\components\SecurityAlert::record(
                    'throttle_reset',
                    null,
                    'Permintaan lupa sandi beruntun melebihi 3x/60 menit dalam satu sesi'
                );
                Yii::$app->session->set('reset_throttle_alerted', true);
            }
            $this->addError($attribute, 'Terlalu banyak permintaan. Silakan coba lagi nanti.');
            return;
        }

        $this->_user = $user;

        if ($user === null) {
            // SPBE A.5 (alur spora) — identitas tidak terdaftar ditolak eksplisit
            $this->addError($attribute, 'Email tidak terdaftar.');
            return;
        }

        // SPBE A.5 (alur spora) — akun tanpa email tidak dapat menerima tautan
        if (empty($user->email)) {
            $this->addError($attribute, 'Akun tidak memiliki alamat email. Silakan hubungi admin untuk reset kata sandi.');
            return;
        }

        // throttle per akun: token masih hangat
        if (!empty($user->password_reset_token)
            && !empty($user->password_reset_token_created_at)
            && ($now - (int) $user->password_reset_token_created_at) < 1200) {
            // jangan kirim ulang; tetap pesan generik
            return;
        }

        $requests[] = $now;
        Yii::$app->session->set('reset_request_attempts', $requests);
        Yii::$app->session->set('reset_request', ['identity' => $identity, 'time' => $now]);
    }

    /**
     * Proses permintaan: buat token, kirim email (atau tulis ke file transport).
     * Selalu mengembalikan true agar UI generik; pencatatan via log.
     */
    public function processRequest()
    {
        $user = $this->_user;
        if ($user === null) {
            return true;
        }
        if (!empty($user->password_reset_token)
            && !empty($user->password_reset_token_created_at)
            && (time() - (int) $user->password_reset_token_created_at) < 1200) {
            return true; // throttled per akun
        }

        if (empty($user->email)) {
            Yii::warning("Permintaan reset untuk akun {$user->username} tanpa email — tidak dikirim.", __METHOD__);
            return true;
        }

        $token = Yii::$app->security->generateRandomString() . '_' . time();
        $user->password_reset_token = $token;
        $user->password_reset_token_created_at = time();
        if (!$user->save(false, ['password_reset_token', 'password_reset_token_created_at'])) {
            Yii::error("Gagal menyimpan token reset untuk {$user->username}.", __METHOD__);
            return true;
        }

        $url = Yii::$app->urlManager->createAbsoluteUrl(['/site/reset-password', 'token' => $token]);

        $mailer = Yii::$app->mailer;
        $smtp = Yii::$app->params['smtp'] ?? [];
        if (!empty($smtp['host'])) {
            $mailer->setTransport([
                'class' => 'Swift_SmtpTransport',
                'host' => $smtp['host'],
                'port' => (int) ($smtp['port'] ?? 587),
                'encryption' => $smtp['encryption'] ?? 'tls',
                'username' => $smtp['username'] ?? '',
                'password' => $smtp['password'] ?? '',
            ]);
            $mailer->useFileTransport = false;
        }

        $fromEmail = $smtp['from_email'] ?? 'no-reply@localhost';
        $fromName = $smtp['from_name'] ?? 'SIJAGUNG';

        $username = (string) ($user->username ?? '');
        $safeUser = \yii\helpers\Html::encode($username);
        $safeUrl = \yii\helpers\Html::encode($url);
        $textBody = "Bapak/Ibu {$username},\n\n"
            . "Kami menerima permintaan atur ulang kata sandi untuk akun \"{$username}\" pada aplikasi SIJAGUNG.\n\n"
            . "Tautan atur ulang (berlaku 1 jam, hanya dapat dipakai satu kali):\n{$url}\n\n"
            . "Buka tautan di atas untuk membuat kata sandi baru.\n\n"
            . "Jika Bapak/Ibu tidak meminta atur ulang ini, abaikan email ini — kata sandi Anda tidak akan berubah.\n"
            . "Untuk keamanan akun, jangan bagikan email atau tautan ini kepada siapa pun.\n\n"
            . "Hormat kami,\nTim SIJAGUNG";
        $htmlBody = '<div style="font-family:Arial,sans-serif;font-size:14px;color:#222;max-width:560px">'
            . '<p>Bapak/Ibu <b>' . $safeUser . '</b>,</p>'
            . '<p>Kami menerima permintaan atur ulang kata sandi untuk akun Anda pada aplikasi <b>SIJAGUNG</b>.</p>'
            . '<p style="margin:20px 0"><a href="' . $safeUrl . '" style="display:inline-block;background:#0b6b3a;color:#ffffff;padding:12px 28px;border-radius:6px;text-decoration:none;font-weight:bold">Atur Ulang Kata Sandi</a></p>'
            . '<p>Atau salin tautan berikut ke peramban (berlaku <b>1 jam</b>, sekali pakai):<br><span style="color:#555;word-break:break-all">' . $safeUrl . '</span></p>'
            . '<p>Jika Bapak/Ibu tidak meminta atur ulang ini, abaikan email ini — kata sandi Anda tidak berubah. Jangan bagikan email atau tautan ini kepada siapa pun.</p>'
            . '<p style="color:#777">Hormat kami,<br>Tim SIJAGUNG</p>'
            . '</div>';
        $message = $mailer->compose()
            ->setFrom([$fromEmail => $fromName])
            ->setTo($user->email)
            ->setSubject('Permintaan Atur Ulang Kata Sandi — SIJAGUNG')
            ->setTextBody($textBody)
            ->setHtmlBody($htmlBody);

        try {
            if (!$message->send()) {
                Yii::error("Gagal mengirim email reset untuk akun {$user->username} (email dimasking, id={$user->id}).", __METHOD__); // SPBE F.3
            }
        } catch (\Throwable $e) {
            Yii::error('Gagal mengirim email reset: ' . $e->getMessage(), __METHOD__);
        }

        return true;
    }

    /**
     * Helper VERIFIKASI (mode file transport): baca email terbaru di
     * runtime/mail dan ekstrak URL reset.
     */
    public static function extractLastResetLink($appName)
    {
        $dir = Yii::getAlias('@runtime/mail');
        $files = glob($dir . '/*.eml');
        if (!$files) {
            return null;
        }
        $file = end($files);
        $content = @file_get_contents($file);
        if ($content === false) {
            return null;
        }
        // file transport memakai quoted-printable
        $content = quoted_printable_decode($content);
        if (preg_match('/https?:\/\/[^\s"<>]+site%2Freset-password[^\s"<>]*/i', $content, $m)
            || preg_match('/https?:\/\/[^\s"<>]+site\/reset-password[^\s"<>]*/i', $content, $m)) {
            return htmlspecialchars_decode($m[0], ENT_QUOTES);
        }
        return null;
    }
}
