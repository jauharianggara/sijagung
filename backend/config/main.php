<?php
$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);


return [
    'on beforeRequest' => function () {
        \common\components\AuditLogger::registerGlobalHooks(); // SPBE F.4
        \common\components\PasswordPolicy::enforce();
    },
    'id' => 'SIJAGUNG',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'backend\controllers',
    'bootstrap' => ['log'],
    'modules' => [
        'mimin' => [
            'class' => '\hscstudio\mimin\Module',
        ],
    ],
    'components' => [
        'request' => [
            'csrfParam' => '_csrf-backend',
            'csrfCookie' => ['httpOnly' => true, 'sameSite' => 'Lax', 'secure' => YII_ENV_PROD],
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ]
        ],
        'formatter' => [
            'class' => 'yii\i18n\Formatter',
            'dateFormat' => 'dd MMMM yyyy',
            'datetimeFormat' => 'dd MMMM yyyy HH:mm:ss',
            'decimalSeparator' => ',',
            'thousandSeparator' => '.',
            'currencyCode' => 'IDR',
            'locale' => 'id_ID',
            'defaultTimeZone' => 'Asia/Jakarta',
            'timeZone'=> 'Asia/Jakarta',
        ],
        'user' => [
            'class' => 'common\components\WebUser',
            'identityClass' => 'common\models\User',
            'enableAutoLogin' => true,
            'identityCookie' => ['name' => '_identity-backend-sijagung', 'httpOnly' => true, 'sameSite' => 'Lax', 'secure' => YII_ENV_PROD],
            // 2 Des 2026 (pola SPORA, ACC user "implementsikan di sijagung"): idle 60 dtk — logout 1 menit setelah aktivitas terakhir.
            // Keep-alive (backend\components\SessionKeepAlive) menjaga sesi hanya selama pengguna aktif & tab terlihat.
            'authTimeout' => 60,
            // SPBE B.9 — batas total sesi sejak login (8 jam), terlepas dari aktivitas
            'absoluteAuthTimeout' => 28800,
        ],
        'session' => [
            // this is the name of the session cookie used for login on the backend
            'name' => 'sijagung-backend-synergy-2026',
            'useStrictMode' => true,
            'cookieParams' => ['httpOnly' => true, 'sameSite' => 'Lax', 'secure' => YII_ENV_PROD],
        ],
        'response' => [
            // SPBE B.6 — HSTS via nginx (always flag), bukan app-level
            // (bug getIsSecure() menyebabkan 500 di spora — jangan ulangi)
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                    'logVars' => [],
                    'fileMode' => 0640, // SPBE F.5
                    'dirMode' => 0750,  // SPBE F.5
                ],
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['info', 'warning', 'error'],
                    // SPBE F.4 — audit log terpadu (JSON-lines, tanpa rahasia; lihat AuditLogger)
                    'categories' => ['audit', 'audit.*', 'security.*'],
                    'logFile' => '@backend/runtime/logs/audit.log',
                    'logVars' => [],
                    'maxFileSize' => 10240,
                    'maxLogFiles' => 10,
                    'fileMode' => 0640,
                    'dirMode' => 0750, // SPBE F.5
                ],
            ],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'enableStrictParsing' => false,
            'showScriptName' => false,
            'rules' => [
            ],
        ],

        'authManager' => [
            'class' => 'yii\rbac\DbManager',
            // only support DbManager
        ],
    ],
    'as access' => [
        'class' => '\hscstudio\mimin\components\AccessControl',
        'allowActions' => [
            // add wildcard allowed action here!
            'site/*',
            'notif/index',
            'berita/view',
            'provinsi/list',
            'kota-kabupaten/list',
            'kecamatan/list',
            'kelurahan/list',
            'sub-unsur/list',
            'hasil-kerja/list',
            'data-proyeksi/total-proyeksi',

            //'debug/*',
            //'mimin/*',
            // only in dev mode
            // 'v1/*' dihapus — module v1 dihapus seluruhnya (SPBE T17)
        ],
    ],
    'params' => $params,
];