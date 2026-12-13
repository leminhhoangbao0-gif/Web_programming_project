<?php
declare(strict_types=1);
namespace Atlas\Controllers\Admin;
use Atlas\Core\{Csrf,Request,Response,Session,View};
use Atlas\Services\AuthService;
final class AdminAuthController {
    public function showLogin(Request $r): void { View::render('admin/auth/login',['title'=>'Đăng nhập quản trị'],'admin'); }
    public function login(Request $r): void {
        Csrf::verify($r); $user=(new AuthService())->attemptLogin((string)$r->input('email'),(string)$r->input('password'),'admin');
        if(!$user){Session::flash('error','Thông tin đăng nhập quản trị không chính xác.');Response::redirect('/admin/login');return;}
        Response::redirect('/admin');
    }
    public function logout(Request $r): void {Csrf::verify($r);(new AuthService())->logout();Response::redirect('/admin/login');}
    public function dashboard(Request $r): void {
        $pdo=\Atlas\Core\Database::connection();
        $stats=['products'=>(int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),'orders'=>(int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),'customers'=>(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),'revenue'=>(int)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='delivered'")->fetchColumn()];
        View::render('admin/dashboard',['title'=>'Tổng quan','stats'=>$stats],'admin');
    }
}
