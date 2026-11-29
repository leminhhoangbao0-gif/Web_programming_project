<?php
declare(strict_types=1);

namespace Atlas\Core;

final class View
{
    /**
     * View::render('shop/auth/login', [...]) -> views/shop/auth/login.php bọc trong layout.
     * Layout mặc định: view bắt đầu bằng "admin/" dùng layouts/admin, còn lại layouts/shop.
     * Ghi đè bằng $data['layout'] (tên layout, hoặc 'none' để không dùng layout).
     */
    public static function render(string $view, array $data = [], ?string $layout = null): void
    {
        $layout ??= isset($data['layout']) && is_string($data['layout']) ? $data['layout'] : null;
        $layout ??= str_starts_with($view, 'admin/') ? 'layouts/admin' : 'layouts/shop';
        unset($data['layout']);

        $content = self::capture($view, $data);

        if ($layout === 'none') {
            echo $content;
            return;
        }

        echo self::capture($layout, $data + ['content' => $content]);
    }

    private static function capture(string $name, array $data): string
    {
        if (str_contains($name, '..') || str_contains($name, "\0")) {
            throw new \InvalidArgumentException('Invalid view name.');
        }

        $file = ATLAS_ROOT . '/views/' . $name . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('View not found: ' . $name);
        }

        return (static function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            try {
                require $__file;
            } catch (\Throwable $e) {
                ob_end_clean();
                throw $e;
            }
            return (string) ob_get_clean();
        })($file, $data);
    }
}
