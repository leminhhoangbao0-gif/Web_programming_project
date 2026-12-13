<?php
declare(strict_types=1);

namespace Atlas\Controllers\Shop;

use Atlas\Core\Request;
use Atlas\Core\View;

final class CartController
{
    public function index(Request $req): void
    {
        View::render('shop/cart/index', [
            'title'    => 'Giỏ hàng',
            'extraCss' => ['/assets/css/shop/catalog.css', '/assets/css/shop/cart.css'],
            'extraJs'  => ['/assets/js/cart-page.js'],
        ]);
    }
}
