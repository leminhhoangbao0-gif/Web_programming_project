<?php
declare(strict_types=1);

use Atlas\Core\Config;
use Atlas\Core\OldInput;

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}

if (!function_exists('e')) {
    /** Escape HTML. Dùng cho MỌI dữ liệu in ra view. */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('app_base')) {
    /** Thư mục con chứa index.php (vd: /Web_programming_project/public). Rỗng nếu chạy ở root. */
    function app_base(): string
    {
        static $base = null;
        if ($base === null) {
            $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
            $dir    = rtrim(dirname($script), '/');
            $base   = ($dir === '.' || $dir === '') ? '' : $dir;
        }
        return $base;
    }
}

if (!function_exists('url')) {
    /** url('/products', ['page' => 2]) -> {base}/products?page=2 */
    function url(string $path = '/', array $query = []): string
    {
        if (preg_match('#^(https?:)?//#', $path) === 1) {
            return $path;
        }

        $path = '/' . ltrim($path, '/');
        $qs   = '';
        if ($query !== []) {
            $qs = (str_contains($path, '?') ? '&' : '?') . http_build_query($query);
        }

        return app_base() . $path . $qs;
    }
}

if (!function_exists('old')) {
    /** Giá trị form cũ (flash 'old'). Chỉ đọc flash một lần mỗi request. */
    function old(string $key, mixed $default = ''): string
    {
        return OldInput::get($key, $default);
    }
}

if (!function_exists('money')) {
    /** Định dạng tiền VND: 1290000 -> "1.290.000 ₫" */
    function money(int|float|string|null $amount): string
    {
        return number_format((float) $amount, 0, ',', '.') . ' ₫';
    }
}
