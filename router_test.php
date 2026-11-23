<?php
// router sementara untuk pengujian php -S (dibuat saat verifikasi; boleh dihapus)
if (php_sapi_name() === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $file = __DIR__ . '/backend/web' . $path;
    if ($path !== '/' && (is_file($file) || is_dir($file))) {
        return false;
    }
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/backend/web/index.php';
