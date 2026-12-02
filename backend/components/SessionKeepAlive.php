<?php

namespace backend\components;

use Yii;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\View;

/**
 * Keep-alive sesi — auto-logout (authTimeout) hanya dihitung saat pengguna TIDAK AKTIF.
 *
 * Mendaftarkan konfigurasi + skrip pemantau aktivitas (backend/web/js/session-keepalive.js)
 * di layout terautentikasi. Aturan idle tetap di sisi server (renewAuthStatus me-refresh
 * __expire pada setiap request); skrip PING /site/keep-alive saat pengguna benar-benar
 * aktif dan tab terlihat, dan LOGOUT OTOMATIS (POST /site/logout) saat pengguna diam
 * selama authTimeout — supaya logout terlihat tanpa harus klik.
 * Interval dari params['sessionKeepAlive'] = ['pingMs' => ..., 'activeMs' => ...].
 */
class SessionKeepAlive
{
    /**
     * @param \yii\web\View $view
     */
    public static function register($view)
    {
        $cfg = Yii::$app->params['sessionKeepAlive'];
        $view->registerJs(
            'window.__skaCfg = ' . Json::encode([
                'url' => Url::to(['/site/keep-alive']),
                'pingMs' => (int) $cfg['pingMs'],
                'activeMs' => (int) $cfg['activeMs'],
                'warnMs' => (int) ($cfg['warnMs'] ?? 15000), // dialog peringatan "Tetap Masuk" pada 15 dtk terakhir
                'authTimeout' => (int) (Yii::$app->user->authTimeout ?: 0),
                'logoutUrl' => Url::to(['/site/logout']),
                'csrfParam' => Yii::$app->request->csrfParam,
                'csrfToken' => Yii::$app->request->csrfToken,
            ]) . ';',
            View::POS_HEAD
        );
        // ?v=<mtime>: staging synergy menyimpan cache js 12 jam (nginx expires) — versi baru harus lolos cache browser.
        $view->registerJsFile(Url::to('@web/js/session-keepalive.js') . '?v=' . (int) @filemtime(Yii::getAlias('@webroot/js/session-keepalive.js')), [
            'depends' => 'yii\web\YiiAsset',
            'position' => View::POS_END,
        ]);
    }
}
