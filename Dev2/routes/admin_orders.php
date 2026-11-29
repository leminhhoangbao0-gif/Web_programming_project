<?php
use Atlas\Controllers\Admin\{InventoryController, OrderController};
use Atlas\Middleware\AdminMiddleware;

$admin = [AdminMiddleware::class];
$router->get('/admin/orders', [OrderController::class, 'index'], $admin);
$router->get('/admin/orders/{id}', [OrderController::class, 'show'], $admin);
$router->post('/admin/orders/{id}/status', [OrderController::class, 'updateStatus'], $admin);

$router->get('/admin/inventory', [InventoryController::class, 'index'], $admin);
$router->post('/admin/inventory/{productId}/adjust', [InventoryController::class, 'adjust'], $admin);
$router->get('/admin/inventory/{productId}/history', [InventoryController::class, 'history'], $admin);
