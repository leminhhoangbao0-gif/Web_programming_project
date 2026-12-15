<?php
use Atlas\Controllers\Admin\ProductController;
use Atlas\Middleware\AdminMiddleware;
$productAdmin = [AdminMiddleware::class];
// Danh sách sản phẩm
$router->get(
    '/admin/products',
    [ProductController::class, 'index'],
    $productAdmin
);
// Form thêm sản phẩm
$router->get(
    '/admin/products/create',
    [ProductController::class, 'create'],
    $productAdmin
);
// Xử lý thêm sản phẩm
$router->post(
    '/admin/products',
    [ProductController::class, 'store'],
    $productAdmin
);
// Form sửa sản phẩm
$router->get(
    '/admin/products/{id}/edit',
    [ProductController::class, 'edit'],
    $productAdmin
);
// Xử lý cập nhật sản phẩm
$router->post(
    '/admin/products/{id}',
    [ProductController::class, 'update'],
    $productAdmin
);
// Ẩn hoặc hiện sản phẩm
$router->post(
    '/admin/products/{id}/toggle',
    [ProductController::class, 'toggle'],
    $productAdmin
);
