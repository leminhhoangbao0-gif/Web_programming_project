<?php
declare(strict_types=1);
use Atlas\Controllers\Shop\{ProductController,CartController,CheckoutController,AccountOrdersController};
use Atlas\Controllers\Admin\AdminAuthController;
use Atlas\Middleware\{CustomerMiddleware,AdminMiddleware};
use Atlas\Core\View;
use Atlas\Repositories\ProductRepository;
$router = new Router();
$router->get('/', function () {
    try { $products=(new ProductRepository())->featured(8); } catch (\Throwable $e) { $products=[]; }
    View::render('shop/home',['title'=>'Trang chủ','products'=>$products]);
});
$router->get('/about', function () { View::render('shop/about',['title'=>'Về Atlas']); });
$router->post('/newsletter', function (\Atlas\Core\Request $r): void {
    \Atlas\Core\Csrf::verify($r);
    $email = strtolower(trim((string)$r->input('email','')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        \Atlas\Core\Session::flash('error','Email chưa hợp lệ.');
        \Atlas\Core\Response::redirect('/');
        return;
    }
    try {
        $st = \Atlas\Core\Database::connection()->prepare('INSERT IGNORE INTO newsletter_subscribers(email) VALUES (?)');
        $st->execute([$email]);
        \Atlas\Core\Session::flash('success','Cảm ơn bạn đã đăng ký nhận tin từ Atlas.');
    } catch (\Throwable $e) {
        \Atlas\Core\Session::flash('error','Chưa thể đăng ký nhận tin. Vui lòng thử lại sau.');
    }
    \Atlas\Core\Response::redirect('/');
});

$router->get('/products',[ProductController::class,'index']);
$router->get('/products/{slug}',[ProductController::class,'show']);
$router->get('/category/{slug}',[ProductController::class,'category']);
$router->get('/cart',[CartController::class,'index']);
$router->post('/cart/add',[CartController::class,'add']);
$router->post('/cart/update',[CartController::class,'update']);
$router->post('/cart/remove/{id}',[CartController::class,'remove']);
$router->get('/checkout',[CheckoutController::class,'index'],[CustomerMiddleware::class]);
$router->post('/checkout',[CheckoutController::class,'place'],[CustomerMiddleware::class]);
$router->get('/account/orders',[AccountOrdersController::class,'index'],[CustomerMiddleware::class]);
$router->post('/account/orders/{code}/cancel',[AccountOrdersController::class,'cancel'],[CustomerMiddleware::class]);
$router->get('/admin/login',[AdminAuthController::class,'showLogin']);
$router->post('/admin/login',[AdminAuthController::class,'login']);
$router->post('/admin/logout',[AdminAuthController::class,'logout']);
$router->get('/admin',[AdminAuthController::class,'dashboard'],[AdminMiddleware::class]);
$router->get('/admin/dashboard',[AdminAuthController::class,'dashboard'],[AdminMiddleware::class]);
require __DIR__.'/shop_auth.php';
require __DIR__.'/admin_products.php';
require __DIR__.'/admin_categories.php';
require __DIR__.'/admin_orders.php';
return $router;
