<?php
$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);

return [
    'id' => 'app-console',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'controllerNamespace' => 'console\controllers',
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'controllerMap' => [
        'fixture' => [
            'class' => 'yii\console\controllers\FixtureController',
            'namespace' => 'common\fixtures',
          ],
    ],
    'components' => [
        'log' => [
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                    'logVars' => [], // SPBE F.3 — konsol tidak mem-dump $_SERVER/$_GET/$_POST/$_SESSION/$_COOKIE
                    'fileMode' => 0640, // SPBE F.5
                    'dirMode' => 0750,  // SPBE F.5
                ],
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['info', 'warning', 'error'],
                    // SPBE F.4 — audit log terpadu (JSON-lines, tanpa rahasia; lihat AuditLogger)
                    'categories' => ['audit', 'audit.*', 'security.*'],
                    'logFile' => '@console/runtime/logs/audit.log',
                    'logVars' => [],
                    'maxFileSize' => 10240,
                    'maxLogFiles' => 10,
                    'fileMode' => 0640,
                ],
            ],
        ],
		'authManager' => [
			'class' => 'yii\rbac\DbManager', // only support DbManager
		],
    ],
    'params' => $params,
];
