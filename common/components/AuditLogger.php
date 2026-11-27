<?php
/**
 * SPBE F.4 — Audit logger terpadu (berkas JSON-lines, tanpa migrasi DB).
 *
 * Kategori log: 'audit.<prefix-kejadian>' (contoh: audit.auth, audit.data) dan
 * 'security.*' dikumpulkan ke satu berkas terpisah @backend/runtime/logs/audit.log
 * (target konfigurasi lihat backend/config/main.php & console/config/main.php).
 *
 * Aturan mutlak (selaras SPBE F.3 — pengecualian/masking log):
 *  - TIDAK PERNAH menulis sandi, auth_key, token, cookie, atau nilai kolom sensitif.
 *  - sanitizeContext() menyamarkan nilai untuk key berpola rahasia -> '***MASKED***'.
 *  - Perubahan data hanya mencatat NAMA tabel, PK, aksi, dan daftar NAMA kolom berubah.
 *  - record() dibungkus try/catch: kegagalan log tidak pernah menjatuhkan alur utama.
 *
 * Kejadian yang dicatat:
 *  - auth.*        : login sukses/gagal, reCAPTCHA gagal, logout (kait eksplisit)
 *  - session.*     : pencabutan sesi, kuki auth key tidak sah, CSRF/bad request
 *  - authz.*       : penolakan akses 403
 *  - validation.*  : kegagalan validasi (nama model + nama field saja)
 *  - data.*        : INSERT/UPDATE/DELETE (hook global ActiveRecord)
 *
 * @author SPBE sijagung2026 (plan F.4, porting spora 7fbb324)
 */
namespace common\components;

use Yii;
use yii\base\Event;
use yii\base\Model;
use yii\db\ActiveRecord;
use yii\web\Response;

class AuditLogger
{
    /** @var bool idempoten-guard untuk registerGlobalHooks() */
    private static $registered = false;

    /** Tabel teknis yang tidak diaudit via hook global (menghindari duplikasi berisik). */
    private static $excludedTables = ['user_device_session', 'security_alert'];

    /**
     * Catat satu kejadian audit sebagai satu baris JSON.
     *
     * @param string $event  nama kejadian berpola "<prefix>.<aksi>", mis. "auth.login_failed"
     * @param array  $context konteks tambahan (otomatis disanitasi, key rahasia -> ***MASKED***)
     * @param string $level  'info'|'warning'|'error'
     */
    public static function record($event, $context = [], $level = 'info')
    {
        try {
            $entry = array_merge(
                self::appContext(),
                [
                    'ts' => (new \DateTime('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d\TH:i:sP'),
                    'event' => (string) $event,
                    'context' => self::sanitizeContext(is_array($context) ? $context : []),
                ]
            );
            $msg = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($msg === false) {
                $msg = json_encode(['ts' => $entry['ts'], 'event' => (string) $event, 'context_error' => true], JSON_UNESCAPED_SLASHES);
            }
            $parts = explode('.', (string) $event);
            $category = 'audit.' . ($parts[0] !== '' ? $parts[0] : 'umum');

            if ($level === 'warning') {
                Yii::warning($msg, $category);
            } elseif ($level === 'error') {
                Yii::error($msg, $category);
            } else {
                Yii::info($msg, $category);
            }
        } catch (\Throwable $e) {
            try {
                Yii::error('AuditLogger gagal merekam "' . (string) $event . '": ' . $e->getMessage(), 'audit.error');
            } catch (\Throwable $ignored) {
                // biarkan senyap — logging tidak boleh menjatuhkan aplikasi
            }
        }
    }

    /**
     * Sanitasi konteks: key yang berpola rahasia disamarkan nilainya;
     * nilai non-skalar (objek/resource) tidak diserialisasi sama sekali.
     */
    public static function sanitizeContext(array $ctx)
    {
        $out = [];
        foreach ($ctx as $k => $v) {
            if (is_array($v)) {
                $out[$k] = self::sanitizeContext($v);
                continue;
            }
            if (preg_match('/(pass|pwd|sandi|secret|token|auth_key|cookie|authorization)/i', (string) $k)) {
                $out[$k] = '***MASKED***';
            } elseif (is_scalar($v) || $v === null) {
                $out[$k] = $v;
            } else {
                $out[$k] = '***NON-SKALAR-DISEMBUNYIKAN***';
            }
        }
        return $out;
    }

    /**
     * Pasang seluruh hook global (dipanggil sekali dari 'on beforeRequest' backend).
     * Idempoten: panggilan berulang tidak menumpuk handler.
     */
    public static function registerGlobalHooks()
    {
        if (self::$registered) {
            return;
        }
        self::$registered = true;

        // Perubahan data (INSERT/UPDATE/DELETE) pada seluruh ActiveRecord.
        Event::on(ActiveRecord::class, ActiveRecord::EVENT_AFTER_INSERT, function ($e) {
            self::onArChanged('data.insert', null, $e);
        });
        Event::on(ActiveRecord::class, ActiveRecord::EVENT_AFTER_UPDATE, function ($e) {
            self::onArChanged('data.update', is_object($e) && isset($e->changedAttributes) ? $e->changedAttributes : [], $e);
        });
        Event::on(ActiveRecord::class, ActiveRecord::EVENT_AFTER_DELETE, function ($e) {
            self::onArChanged('data.delete', null, $e);
        });

        // Otorisasi gagal (403) dan CSRF/bad request (400 pada POST).
        Event::on(Response::class, Response::EVENT_BEFORE_SEND, function ($e) {
            self::onResponseSend($e);
        });

        // Kegagalan validasi model (nama model + nama field saja; LoginForm sudah
        // dicatat khusus sebagai auth.login_failed — jangan dobel).
        Event::on(Model::class, Model::EVENT_AFTER_VALIDATE, function ($e) {
            self::onAfterValidate($e);
        });
    }

    private static function onArChanged($action, $changedAttributes, $e)
    {
        try {
            $model = $e->sender;
            if (!$model instanceof ActiveRecord) {
                return;
            }
            $table = trim(str_replace(['{{', '}}', '%'], '', (string) $model::tableName()));
            if (in_array($table, self::$excludedTables, true)) {
                return;
            }
            $ctx = ['table' => $table, 'pk' => self::pkValue($model)];
            if ($action === 'data.update' && is_array($changedAttributes)) {
                $cols = array_map('strval', array_keys($changedAttributes));
                $ctx['changed_columns'] = $cols;
                $sensitive = array_values(array_intersect($cols, ['password_hash', 'auth_key', 'password_reset_token']));
                if (!empty($sensitive)) {
                    // hanya NAMA kolom sensitif yang berubah — tanpa nilai lama/baru
                    $ctx['sensitive_changed'] = $sensitive;
                }
            }
            self::record($action, $ctx, 'info');
        } catch (\Throwable $ex) {
            self::record('audit.internal_error', ['where' => 'onArChanged', 'message' => $ex->getMessage()], 'error');
        }
    }

    private static function onResponseSend($e)
    {
        try {
            $resp = $e->sender;
            if (!$resp instanceof Response) {
                return;
            }
            $code = (int) $resp->getStatusCode();
            if ($code === 403) {
                self::record('authz.denied', ['status' => 403], 'warning');
            } elseif ($code === 400 && Yii::$app->has('request') && Yii::$app->getRequest()->getIsPost()) {
                self::record('session.csrf_or_bad_request', ['status' => 400], 'warning');
            }
        } catch (\Throwable $ex) {
            self::record('audit.internal_error', ['where' => 'onResponseSend', 'message' => $ex->getMessage()], 'error');
        }
    }

    private static function onAfterValidate($e)
    {
        try {
            $model = $e->sender;
            if (!$model instanceof Model || $model instanceof \common\models\LoginForm) {
                return;
            }
            if (!$model->hasErrors()) {
                return;
            }
            self::record('validation.failed', [
                'model' => get_class($model),
                'failed_fields' => array_keys($model->getErrors()),
            ], 'warning');
        } catch (\Throwable $ex) {
            self::record('audit.internal_error', ['where' => 'onAfterValidate', 'message' => $ex->getMessage()], 'error');
        }
    }

    /** PK aman-JSON: skalar langsung, komposit disanitasi per key. */
    private static function pkValue($model)
    {
        $pk = $model->getPrimaryKey();
        if (is_array($pk)) {
            return self::sanitizeContext($pk);
        }
        return $pk;
    }

    /** Identitas & konteks request untuk tiap baris audit (semua dibungkus guard). */
    private static function appContext()
    {
        $ctx = ['user_id' => null, 'username' => null, 'ip' => null, 'method' => null, 'route' => null];
        try {
            $app = Yii::$app;
            if ($app === null) {
                return $ctx;
            }
            if ($app->has('user')) {
                $u = $app->get('user');
                if ($u instanceof \yii\web\User && !$u->getIsGuest()) {
                    $ctx['user_id'] = $u->getId();
                    $ident = $u->getIdentity();
                    $ctx['username'] = $ident !== null ? (string) ($ident->username ?? '') : null;
                }
            }
            if ($app->has('request')) {
                $req = $app->get('request');
                if ($req instanceof \yii\web\Request) {
                    $ctx['ip'] = $req->getUserIP();
                    try {
                        $ctx['method'] = $req->getMethod();
                    } catch (\Throwable $ignored) {
                    }
                }
                $route = $app->requestedRoute;
                if ((empty($route)) && $req instanceof \yii\web\Request) {
                    $route = $req->getPathInfo();
                }
                $ctx['route'] = $route !== null ? (string) $route : null;
            }
        } catch (\Throwable $ignored) {
            // konteks tidak tersedia — tetap rekam kejadian minimalnya
        }
        return $ctx;
    }
}
