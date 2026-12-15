<?php
use Atlas\Controllers\Admin\CategoryController;
use Atlas\Middleware\AdminMiddleware;
$categoryAdmin = [AdminMiddleware::class];
// Danh sách danh mục
$router->get(
    '/admin/categories',
    [CategoryController::class, 'index'],
    $categoryAdmin
);
// Thêm danh mục
$router->post(
    '/admin/categories',
    [CategoryController::class, 'store'],
    $categoryAdmin
);
// Ẩn / hiện danh mục
$router->post(
    '/admin/categories/{id}/toggle',
    [CategoryController::class, 'toggle'],
    $categoryAdmin
);
