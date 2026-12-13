<?php
declare(strict_types=1);

namespace Atlas\Core;

final class Response
{
    public static function redirect(string $to, int $status = 302): void
    {
        header('Location: ' . $to, true, $status);
        exit;
    }

    public static function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function text(string $text, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/plain; charset=utf-8');
        echo $text;
        exit;
    }

    public static function error(string $code, string $message, int $status = 400): void
    {
        self::json([
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], $status);
    }

    public static function notFound(): void
    {
        http_response_code(404);
        echo '404 - Page Not Found';
        exit;
    }

    public static function forbidden(): void
    {
        http_response_code(403);
        echo '403 - Forbidden';
        exit;
    }
}
