<?php
declare(strict_types=1);

namespace Atlas\Controllers\Shop;

use Atlas\Core\Csrf;
use Atlas\Core\Paginator;
use Atlas\Core\Request;
use Atlas\Core\Response;
use Atlas\Core\Session;
use Atlas\Core\View;
use Atlas\Repositories\OrderRepository;
use Atlas\Repositories\PaymentRepository;
use Atlas\Repositories\ProductRepository;
use Atlas\Services\AuthService;
use Atlas\Services\OrderService;
use DomainException;

final class OrderHistoryController
{
    public function index(Request $req): void
    {
        $user   = (new AuthService())->currentUser();
        $page   = max(1, (int) $req->query('page', 1));
        $result = (new OrderRepository())->listByUser($user->id, $page, 10);

        View::render('shop/orders/index', [
            'title'     => 'Đơn hàng của tôi',
            'orders'    => $result['items'],
            'paginator' => new Paginator($result['total'], $page, 10),
            'extraCss'  => ['/assets/css/shop/account.css', '/assets/css/shop/catalog.css'],
        ]);
    }

    public function show(Request $req): void
    {
        $user   = (new AuthService())->currentUser();
        $orders = new OrderRepository();
        $order  = $orders->findForUser((string) $req->param('code'), $user->id);
        if ($order === null) {
            Response::notFound();
        }

        View::render('shop/orders/show', [
            'title'    => 'Đơn hàng ' . $order->orderCode,
            'order'    => $order,
            'history'  => $orders->history($order->id),
            'payment'  => (new PaymentRepository())->latestForOrder($order->id),
            'slugs'    => $this->slugs($order->items),
            'extraCss' => ['/assets/css/shop/account.css', '/assets/css/shop/catalog.css'],
        ]);
    }

    private function slugs(array $items): array
    {
        $ids = array_map(static fn($item): int => $item->productId, $items);
        $result = [];
        foreach ((new ProductRepository())->findManyByIds($ids) as $id => $product) {
            if ($product->isPublic()) {
                $result[$id] = $product->slug;
            }
        }
        return $result;
    }

    public function cancel(Request $req): void
    {
        Csrf::verify($req);
        $user = (new AuthService())->currentUser();
        $code = (string) $req->param('code');

        try {
            (new OrderService())->cancelByCustomer($code, $user->id);
            Session::flash('success', 'Đã hủy đơn hàng ' . $code . '.');
        } catch (DomainException $e) {
            if ($e->getMessage() === 'NOT_FOUND') {
                Response::notFound();
            }
            Session::flash('error', 'Chỉ có thể hủy đơn hàng đang chờ xác nhận.');
        }
        Response::redirect('/account/orders/' . rawurlencode($code));
    }
}
