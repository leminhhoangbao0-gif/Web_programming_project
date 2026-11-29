<?php
declare(strict_types=1);

namespace Atlas\Controllers\Admin;

use Atlas\Core\Csrf;
use Atlas\Core\Request;
use Atlas\Core\Response;
use Atlas\Core\Session;
use Atlas\Core\Validator;
use Atlas\Core\View;
use Atlas\Services\AuthService;

final class AuthController
{
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    public function showLogin(Request $req): void
    {
        if ($this->auth->check('admin')) {
            Response::redirect('/admin');
        }

        View::render('admin/auth/login', [
            'title'    => 'Đăng nhập quản trị',
            'layout'   => 'layouts/admin_bare',
            'redirect' => $this->sanitizeRedirect((string) $req->query('redirect', '')),
        ]);
    }

    public function login(Request $req): void
    {
        Csrf::verify($req);

        $redirect = $this->sanitizeRedirect((string) $req->input('redirect', ''));
        $back     = '/admin/login' . ($redirect !== '/admin' ? '?redirect=' . urlencode($redirect) : '');

        $v = (new Validator($req->all()))
            ->required('email', 'Email')->email('email', 'Email')
            ->required('password', 'Mật khẩu');

        if (!$v->passes()) {
            Session::flash('errors', $v->errors());
            Session::flash('old', ['email' => $req->input('email')]);
            Response::redirect($back);
        }

        $user = $this->auth->attemptLogin(
            (string) $req->input('email'),
            (string) $req->input('password'),
            'admin'
        );

        if ($user === null) {
            Session::flash('error', 'Email hoặc mật khẩu không chính xác.');
            Session::flash('old', ['email' => $req->input('email')]);
            Response::redirect($back);
        }

        Response::redirect($redirect);
    }

    public function logout(Request $req): void
    {
        Csrf::verify($req);
        $this->auth->logout();
        Response::redirect('/admin/login');
    }

    /** Chỉ cho phép quay lại trang trong /admin (chống open redirect). */
    private function sanitizeRedirect(string $path): string
    {
        if (
            ($path === '/admin' || str_starts_with($path, '/admin/'))
            && !str_starts_with($path, '//')
            && !str_contains($path, '\\')
            && !str_starts_with($path, '/admin/login')
        ) {
            return $path;
        }

        return '/admin';
    }
}
