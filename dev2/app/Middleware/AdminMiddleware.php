<?php
declare(strict_types=1);

namespace Atlas\Middleware;

use Atlas\Core\Config;
use Atlas\Core\Request;
use Atlas\Core\Response;
use Atlas\Core\Session;
use Atlas\Services\AuthService;

/**
 * Bảo vệ toàn bộ /admin/* : phải đăng nhập, đúng role admin, và không quá thời gian idle.
 */
final class AdminMiddleware implements Middleware
{
    public function handle(Request $r): void
    {
        $auth = new AuthService();
        $user = $auth->currentUser();

        if ($user === null) {
            if ($r->isJson()) {
                Response::error('UNAUTHENTICATED', 'Authentication required.', 401);
            }

            $target = $r->method() === 'GET' ? '/admin/login?redirect=' . urlencode($r->path()) : '/admin/login';
            Response::redirect($target);
        }

        // Đã đăng nhập nhưng không phải admin (vd: khách hàng) => 403
        if (!$user->isAdmin()) {
            if ($r->isJson()) {
                Response::error('FORBIDDEN', 'Admin access required.', 403);
            }
            Response::forbidden('Khu vực này chỉ dành cho quản trị viên.');
        }

        if ($auth->isTimedOut((int) Config::get('app.admin_idle_seconds', 1800))) {
            $auth->logout();

            if ($r->isJson()) {
                Response::error('SESSION_EXPIRED', 'Session expired.', 401);
            }

            Session::start(); // logout() đã hủy session, mở lại để lưu thông báo flash
            Session::flash('error', 'Phiên làm việc đã hết hạn do không hoạt động. Vui lòng đăng nhập lại.');
            Response::redirect('/admin/login');
        }

        $auth->touchActivity();
    }
}
