<?php
declare(strict_types=1);
namespace Atlas\Middleware;
use Atlas\Services\AuthService;
use Atlas\Core\Response;
final class AdminMiddleware implements Middleware {
    public function handle(): void {
        $auth=new AuthService();
        if(!$auth->check('admin')) Response::redirect('/admin/login');
        if($auth->isTimedOut(1800)){ $auth->logout(); Response::redirect('/admin/login?expired=1'); }
        $auth->touchActivity();
    }
}
