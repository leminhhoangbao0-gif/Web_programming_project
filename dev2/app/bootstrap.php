<?php
declare(strict_types=1);

use Atlas\Core\Config;

if (!defined('ATLAS_ROOT')) {
    define('ATLAS_ROOT', dirname(__DIR__));
}

// PSR-4 autoload thủ công: Atlas\Foo\Bar  ->  app/Foo/Bar.php
spl_autoload_register(static function (string $class): void {
    $prefix = 'Atlas\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/helpers.php';

Config::load(require ATLAS_ROOT . '/config/config.php');
date_default_timezone_set((string) Config::get('app.timezone', 'Asia/Ho_Chi_Minh'));
mb_internal_encoding('UTF-8');

set_exception_handler(static function (\Throwable $e): void {
    error_log((string) $e);

    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
    }

    $debug = (bool) Config::get('app.debug', false);
    $wantsJson = str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');

    if ($wantsJson) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'success' => false,
            'error'   => ['code' => 'SERVER_ERROR', 'message' => $debug ? $e->getMessage() : 'Server error.'],
        ], JSON_UNESCAPED_UNICODE);
        return;
    }

    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>Lỗi hệ thống</title></head>'
        . '<body style="font-family:sans-serif;max-width:720px;margin:48px auto;padding:0 16px">'
        . '<h1>Đã có lỗi xảy ra</h1><p>Vui lòng thử lại sau.</p>';
    if ($debug) {
        echo '<pre style="background:#f1f5f9;padding:12px;overflow:auto">'
            . htmlspecialchars($e::class . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine(), ENT_QUOTES, 'UTF-8')
            . '</pre>';
    }
    echo '</body></html>';
});
