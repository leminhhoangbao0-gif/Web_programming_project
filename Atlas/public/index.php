<?php
declare(strict_types=1);

session_start();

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