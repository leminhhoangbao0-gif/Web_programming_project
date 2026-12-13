<?php
declare(strict_types=1);
namespace Atlas\Middleware;
use Atlas\Services\AuthService;
use Atlas\Core\Response;
final class CustomerMiddleware implements Middleware {
    public function handle(): void {
        $auth=new AuthService();
        if(!$auth->check('customer')) Response::redirect('/login?redirect='.urlencode($_SERVER['REQUEST_URI']??'/account/profile'));
        if($auth->isTimedOut(7200)){ $auth->logout(); Response::redirect('/login?expired=1'); }
        $auth->touchActivity();
    }
}
