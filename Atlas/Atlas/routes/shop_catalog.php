<?php
declare(strict_types=1);

use Atlas\Controllers\Shop\CatalogController;
use Atlas\Controllers\Shop\HomeController;
use Atlas\Controllers\Shop\OrderHistoryController;
use Atlas\Controllers\Shop\ReviewController;
use Atlas\Middleware\CustomerMiddleware;

$router->get('/', [HomeController::class, 'index']);
$router->get('/products', [CatalogController::class, 'index']);
$router->get('/category/{slug}', [CatalogController::class, 'category']);
$router->get('/product/{slug}', [CatalogController::class, 'show']);
$router->post('/product/{slug}/reviews', [ReviewController::class, 'store'], [CustomerMiddleware::class]);

$router->get('/account/orders', [OrderHistoryController::class, 'index'], [CustomerMiddleware::class]);
$router->get('/account/orders/{code}', [OrderHistoryController::class, 'show'], [CustomerMiddleware::class]);
$router->post('/account/orders/{code}/cancel', [OrderHistoryController::class, 'cancel'], [CustomerMiddleware::class]);
