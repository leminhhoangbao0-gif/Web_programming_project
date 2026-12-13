<?php
declare(strict_types=1);

namespace Atlas\Controllers\Shop;

use Atlas\Core\Csrf;
use Atlas\Core\Request;
use Atlas\Core\Response;
use Atlas\Services\AuthService;
use Atlas\Services\CartService;
use DomainException;

final class CartApiController
{
    private CartService $cart;
    private AuthService $auth;

    public function __construct()
    {
        $this->cart = new CartService();
        $this->auth = new AuthService();
    }

    public function show(Request $req): void
    {
        Response::ok($this->cart->getCart($this->userId())->toArray());
    }

    public function add(Request $req): void
    {
        Csrf::verify($req);
        try {
            $cart = $this->cart->add($this->userId(), (int) $req->input('product_id'), max(1, (int) $req->input('quantity', 1)));
            Response::ok($cart->toArray());
        } catch (DomainException $e) {
            $this->fail($e->getMessage());
        }
    }

    public function update(Request $req): void
    {
        Csrf::verify($req);
        $cart = $this->cart->update($this->userId(), (int) $req->input('product_id'), (int) $req->input('quantity', 0));
        Response::ok($cart->toArray());
    }

    public function remove(Request $req): void
    {
        Csrf::verify($req);
        Response::ok($this->cart->remove($this->userId(), (int) $req->input('product_id'))->toArray());
    }

    public function preview(Request $req): void
    {
        Csrf::verify($req);
        $items = $req->input('items', []);
        Response::ok($this->cart->previewGuestCart(is_array($items) ? $items : [])->toArray());
    }

    public function merge(Request $req): void
    {
        Csrf::verify($req);
        $items = $req->input('items', []);
        Response::ok($this->cart->mergeGuestCart($this->userId(), is_array($items) ? $items : [])->toArray());
    }

    private function userId(): int
    {
        $user = $this->auth->currentUser();
        if ($user === null || $user->role !== 'customer') {
            Response::error('UNAUTHENTICATED', 'Vui lòng đăng nhập.', 401);
        }
        return $user->id;
    }

    private function fail(string $code): never
    {
        $messages = [
            'PRODUCT_UNAVAILABLE' => 'Sản phẩm không còn được bán.',
            'OUT_OF_STOCK'        => 'Sản phẩm đã hết hàng.',
        ];
        Response::error($code, $messages[$code] ?? 'Không thể cập nhật giỏ hàng.', 400);
    }
}
