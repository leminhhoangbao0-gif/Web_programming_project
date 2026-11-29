<?php
declare(strict_types=1);

namespace Atlas\Core;

final class Response
{
    /** Dùng cho test: nếu gán, được gọi thay cho exit (closure nên ném exception). */
    public static ?\Closure $onTerminate = null;

    /** Dùng cho test: thông tin phản hồi gần nhất. */
    public static array $last = [];

    private static function terminate(): never
    {
        if (self::$onTerminate !== null) {
            (self::$onTerminate)();
        }
        exit;
    }

    public static function redirect(string $path, int $status = 302): never
    {
        $location = url($path);
        self::$last = ['type' => 'redirect', 'status' => $status, 'location' => $location];

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close(); // đảm bảo flash đã được lưu trước khi chuyển trang
        }
        if (!headers_sent()) {
            header('Location: ' . $location, true, $status);
        }
        self::terminate();
    }

    public static function json(array $data, int $status = 200): never
    {
        self::$last = ['type' => 'json', 'status' => $status, 'body' => $data];

        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        self::terminate();
    }

    /** Lỗi JSON thống nhất: {"success":false,"error":{"code":"...","message":"..."}} */
    public static function error(string $code, string $message, int $status = 400): never
    {
        self::json(['success' => false, 'error' => ['code' => $code, 'message' => $message]], $status);
    }

    public static function forbidden(string $message = 'Bạn không có quyền thực hiện thao tác này.'): never
    {
        self::abort(403, $message);
    }

    public static function notFound(string $message = 'Không tìm thấy trang bạn yêu cầu.'): never
    {
        self::abort(404, $message);
    }

    public static function abort(int $status, string $message): never
    {
        $request = Request::current();

        if ($request !== null && $request->isJson()) {
            self::error('HTTP_' . $status, $message, $status);
        }

        self::$last = ['type' => 'page', 'status' => $status, 'message' => $message];
        if (!headers_sent()) {
            http_response_code($status);
        }

        $isAdmin = $request !== null && str_starts_with($request->path(), '/admin');
        View::render('errors/error', [
            'title'   => 'Lỗi ' . $status,
            'status'  => $status,
            'message' => $message,
            'layout'  => $isAdmin ? 'layouts/admin_bare' : null,
        ]);
        self::terminate();
    }
}
