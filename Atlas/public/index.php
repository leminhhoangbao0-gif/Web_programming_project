<?php
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'Atlas\\';
    $baseDir = __DIR__ . '/../app/';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('url')) {
    function url(string $path): string
    {
        return $path;
    }
}
if (!function_exists('csrf_field')) {
    function csrf_field(): string { return \Atlas\Core\Csrf::field(); }
}
if (!function_exists('money')) {
    function money(mixed $value): string { return number_format((int)$value, 0, ',', '.') . '₫'; }
}
if (!function_exists('error_message')) {
    function error_message(string $code): string { return match($code) { 'ORDER_NOT_FOUND'=>'Không tìm thấy đơn hàng.','INVALID_TRANSITION'=>'Trạng thái đơn hàng không hợp lệ.','INSUFFICIENT_STOCK'=>'Không đủ hàng trong kho.','PRODUCT_NOT_FOUND'=>'Không tìm thấy sản phẩm.','NEGATIVE_STOCK'=>'Số lượng tồn kho không thể âm.', default=>'Đã xảy ra lỗi. Vui lòng thử lại.' }; }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        $old = $GLOBALS['__old_input'] ?? [];
        return is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
    }
}

\Atlas\Core\Session::start();

require_once __DIR__ . '/../app/Core/Router.php';

$router = require __DIR__ . '/../routes/web.php';
$router->dispatch();