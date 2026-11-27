<?php

namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\db\Query;
use common\components\KeyManager;
use common\components\PasswordPolicy;
use common\models\User;

/**
 * SPBE E.3 — Perintah CLI manajemen kunci kriptografi SIJAGUNG.
 *
 * Contoh penggunaan:
 *   php yii key/status
 *   php yii key/rotate-cookie-key --reason=compromised
 *   php yii key/rotate-cookie-key --reason=crypto_period --dryRun=1
 *   php yii key/update-expired
 *   php yii key/rotate-auth-keys --userId=123 --reason=compromised
 *   php yii key/rotate-auth-keys --userId=all --dryRun=1
 *   php yii key/verify-kdf
 */
class KeyController extends Controller
{
    /** @var string Alasan rotasi: 'compromised' (re-keying) atau 'crypto_period' (key update). */
    public $reason = KeyManager::REASON_COMPROMISED;

    /** @var int Paksa rotasi walau crypto period belum habis (1 = ya, 0 = tidak). */
    public $force = 0;

    /** @var int Simulasi tanpa menulis berkas atau mengubah DB (1 = ya, 0 = tidak). */
    public $dryRun = 0;

    /** @var string|null Override path main-local.php target (berguna untuk pengujian). */
    public $target = null;

    /** @var string ID user target atau 'all' untuk seluruh akun aktif. */
    public $userId = 'all';

    /** @var int Cabut sesi aktif saat merotasi auth_key (1 = ya, 0 = tidak). */
    public $revokeSessions = 1;

    public function options($actionID)
    {
        return array_merge(parent::options($actionID), [
            'reason',
            'force',
            'dryRun',
            'target',
            'userId',
            'revokeSessions',
        ]);
    }

    /**
     * Menampilkan status penyimpanan kunci di luar repo dan siklus crypto period.
     */
    public function actionStatus()
    {
        $configFile = $this->target ?: KeyManager::defaultCookieConfigFile();
        $key = KeyManager::extractCookieValidationKey($configFile);
        $meta = KeyManager::readMetadata();
        $period = KeyManager::cryptoPeriodStatus($meta);

        $this->stdout("=== SPBE E.3 — Status Manajemen Kunci SIJAGUNG ===\n");
        $this->stdout('Berkas kunci lokal : ' . $configFile . (is_file($configFile) ? " [ADA]\n" : " [TIDAK ADA]\n"));
        if ($key !== null) {
            $this->stdout('Panjang cookieKey  : ' . strlen($key) . " karakter\n");
            $this->stdout('Sidik jari         : ' . KeyManager::fingerprint($key) . "\n");
        } else {
            $this->stdout("cookieValidationKey: [TIDAK DITEMUKAN]\n");
        }

        $this->stdout('Crypto period      : ' . $period['crypto_period_days'] . " hari\n");
        $this->stdout('Status periode     : ' . strtoupper($period['status']));
        if ($period['days_remaining'] !== null) {
            $this->stdout(' (sisa ' . $period['days_remaining'] . ' hari, berakhir ' . $period['expires_at'] . ')');
        }
        $this->stdout("\n");

        $totalAktif = (int) (new Query())
            ->from('{{%user}}')
            ->where(['status' => User::STATUS_ACTIVE])
            ->count();
        $authKeyTerisi = (int) (new Query())
            ->from('{{%user}}')
            ->where(['status' => User::STATUS_ACTIVE])
            ->andWhere(['and', ['is not', 'auth_key', null], ['<>', 'auth_key', '']])
            ->count();

        $this->stdout("Akun aktif         : {$totalAktif} (auth_key terisi: {$authKeyTerisi}/{$totalAktif})\n");
        $this->stdout('Umur maks sandi    : ' . PasswordPolicy::UMUR_MAKS_HARI . " hari (peringatan H-" . PasswordPolicy::PERINGATAN_HARI . ")\n");

        return ExitCode::OK;
    }

    /**
     * Re-keying (compromised) atau Key Update (crypto_period) untuk cookieValidationKey.
     */
    public function actionRotateCookieKey()
    {
        $configFile = $this->target ?: KeyManager::defaultCookieConfigFile();
        $meta = KeyManager::readMetadata();
        $period = KeyManager::cryptoPeriodStatus($meta);

        if ($this->reason === KeyManager::REASON_CRYPTO_PERIOD && !$this->force && $period['status'] === 'ok') {
            $this->stdout(
                'Crypto period cookieValidationKey belum habis (sisa ' . $period['days_remaining']
                . " hari). Gunakan --force=1 atau --reason=compromised untuk rotasi segera.\n"
            );
            return ExitCode::OK;
        }

        $res = KeyManager::rotateCookieValidationKey(
            $configFile,
            $this->reason,
            (bool) $this->dryRun
        );

        $mode = $res['dry_run'] ? '[DRY-RUN] ' : '';
        $this->stdout($mode . "Rotasi cookieValidationKey selesai.\n");
        $this->stdout('  Alasan          : ' . $res['reason'] . "\n");
        $this->stdout('  Target          : ' . $res['target_file'] . "\n");
        $this->stdout('  Sidik jari lama : ' . $res['old_fingerprint'] . "\n");
        $this->stdout('  Sidik jari baru : ' . $res['new_fingerprint'] . ' (' . $res['key_length'] . " karakter)\n");
        $this->stdout('  Berlaku hingga  : ' . $res['expires_at'] . "\n");
        if ($res['backup_file'] !== null) {
            $this->stdout('  Cadangan        : ' . $res['backup_file'] . "\n");
        }
        $this->stdout("  Dampak          : Semua kuki HMAC lama (_csrf-backend, _identity-backend) otomatis tidak berlaku.\n");

        return ExitCode::OK;
    }

    /**
     * Key Update Function terjadwal (siap cron): rotasi cookieValidationKey bila crypto period habis,
     * dan audit umur sandi yang melampaui batas crypto period 180 hari.
     */
    public function actionUpdateExpired()
    {
        $configFile = $this->target ?: KeyManager::defaultCookieConfigFile();
        $meta = KeyManager::readMetadata();
        $period = KeyManager::cryptoPeriodStatus($meta);

        $this->stdout("=== SPBE E.3 — Pembaruan Kunci Berkala (Key Update) ===\n");
        $this->stdout('Status cookieValidationKey: ' . strtoupper($period['status']) . "\n");

        if ($period['status'] === 'expired' || $period['status'] === 'untracked') {
            $res = KeyManager::rotateCookieValidationKey(
                $configFile,
                KeyManager::REASON_CRYPTO_PERIOD,
                (bool) $this->dryRun
            );
            $mode = $res['dry_run'] ? '[DRY-RUN] ' : '';
            $this->stdout($mode . 'cookieValidationKey diperbarui: ' . $res['old_fingerprint'] . ' -> ' . $res['new_fingerprint'] . "\n");
            $this->stdout('  Crypto period baru hingga: ' . $res['expires_at'] . "\n");
        } else {
            $this->stdout('cookieValidationKey masih berlaku (sisa ' . $period['days_remaining'] . " hari) — tidak dirotasi.\n");
        }

        $cutoff = date('Y-m-d H:i:s', time() - (PasswordPolicy::UMUR_MAKS_HARI * 86400));
        $expiredPwdCount = (int) (new Query())
            ->from('{{%user}}')
            ->where(['status' => User::STATUS_ACTIVE])
            ->andWhere(['or', ['password_changed_at' => null], ['<', 'password_changed_at', $cutoff]])
            ->count();
        $this->stdout('Akun aktif melewati umur sandi ' . PasswordPolicy::UMUR_MAKS_HARI . " hari: {$expiredPwdCount} (dipaksa ganti otomatis oleh PasswordPolicy::enforce()).\n");

        return ExitCode::OK;
    }

    /**
     * Re-keying auth_key untuk satu user (--userId=ID) atau seluruh akun aktif (--userId=all).
     */
    public function actionRotateAuthKeys()
    {
        $query = User::find()->where(['status' => User::STATUS_ACTIVE]);
        if ($this->userId !== 'all') {
            $id = (int) $this->userId;
            if ($id <= 0) {
                $this->stderr("Parameter --userId harus angka positif atau 'all'.\n");
                return ExitCode::DATAERR;
            }
            $query->andWhere(['id' => $id]);
        }

        $users = $query->all();
        if (empty($users)) {
            $this->stdout("Tidak ada akun aktif yang cocok.\n");
            return ExitCode::OK;
        }

        $mode = $this->dryRun ? '[DRY-RUN] ' : '';
        $rotated = 0;
        $revokedTotal = 0;

        foreach ($users as $user) {
            if ($this->dryRun) {
                $this->stdout(sprintf(
                    "%sUser #%d (%s): auth_key %s -> akan dirotasi (alasan=%s, cabut_sesi=%s)\n",
                    $mode,
                    $user->id,
                    $user->username,
                    KeyManager::fingerprint((string) $user->auth_key),
                    $this->reason,
                    $this->revokeSessions ? 'ya' : 'tidak'
                ));
                $rotated++;
                continue;
            }

            $res = KeyManager::rotateUserAuthKey($user, (bool) $this->revokeSessions, false);
            $rotated++;
            $revokedTotal += $res['sessions_revoked'];
        }

        $this->stdout(sprintf(
            "%sRingkasan re-keying auth_key (%s): %d akun diproses, %d sesi perangkat dicabut.\n",
            $mode,
            $this->reason,
            $rotated,
            $revokedTotal
        ));

        return ExitCode::OK;
    }

    /**
     * Verifikasi fungsi derivasi kunci (KDF): HKDF-SHA256 (RFC 5869) & PBKDF2-SHA256 (RFC 2898).
     */
    public function actionVerifyKdf()
    {
        $demoMaster = Yii::$app->security->generateRandomString(32);
        $salt = Yii::$app->security->generateRandomKey(16);

        $kSessionA = KeyManager::deriveSessionKey($demoMaster, 'session-mac', $salt, 32);
        $kSessionB = KeyManager::deriveSessionKey($demoMaster, 'session-mac', $salt, 32);
        $kExport   = KeyManager::deriveSessionKey($demoMaster, 'export-integrity', $salt, 32);
        $kPbkdf2   = KeyManager::derivePasswordKey('ContohUjiSandi#2026', $salt, 100000, 32);

        $okDet = hash_equals($kSessionA, $kSessionB);
        $okSep = !hash_equals($kSessionA, $kExport);
        $okLen = (strlen($kSessionA) === 32 && strlen($kPbkdf2) === 32);

        $this->stdout("=== SPBE E.3 — Verifikasi Key Derivation Function (KDF) ===\n");
        $this->stdout('HKDF-SHA256 (RFC 5869) deterministik  : ' . ($okDet ? 'LULUS' : 'GAGAL') . "\n");
        $this->stdout('HKDF-SHA256 pemisahan konteks/domain  : ' . ($okSep ? 'LULUS' : 'GAGAL') . "\n");
        $this->stdout('PBKDF2-SHA256 (RFC 2898, 100.000 iter): ' . ($okLen ? 'LULUS' : 'GAGAL') . " (32 byte)\n");

        return ($okDet && $okSep && $okLen) ? ExitCode::OK : ExitCode::UNSPECIFIED_ERROR;
    }
}
