<?php
declare(strict_types=1);

namespace Atlas\Core;

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'shop'): void
    {
        $viewFile = __DIR__ . '/../../views/' . $template . '.php';
        $layoutFile = __DIR__ . '/../../views/layouts/' . ($layout === 'admin' ? 'admin' : 'shop') . '.php';

        if (!is_file($viewFile)) {
            http_response_code(500);
            echo 'View not found: ' . htmlspecialchars($template, ENT_QUOTES, 'UTF-8');
            return;
        }

        extract($data, EXTR_SKIP);

        // Provide helper functions in view scope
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
                $old = \Atlas\Core\Session::flash('old');
                if (is_array($old) && array_key_exists($key, $old)) {
                    // Re-store so multiple calls in same request work? no, flash consumes.
                    // We'll handle by storing in a static cache.
                }
                return $default;
            }
        }

        // Better old() handling: capture once per request
        $GLOBALS['__old_input'] = $GLOBALS['__old_input'] ?? null;
        if ($GLOBALS['__old_input'] === null) {
            $GLOBALS['__old_input'] = \Atlas\Core\Session::flash('old');
            if (!is_array($GLOBALS['__old_input'])) {
                $GLOBALS['__old_input'] = [];
            }
        }

        // redefine old to use cached
        // (simple approach: views call old() which reads global)
        
        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if (is_file($layoutFile)) {
            require $layoutFile;
        } else {
            echo $content;
        }
    }
}

// Global helpers for views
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
