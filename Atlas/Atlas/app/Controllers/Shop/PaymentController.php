<?php
declare(strict_types=1);

namespace Atlas\Controllers\Shop;

use Atlas\Core\Csrf;
use Atlas\Core\Request;
use Atlas\Core\Response;
use Atlas\Core\Session;
use Atlas\Core\View;
use Atlas\Models\Order;
use Atlas\Repositories\OrderRepository;
use Atlas\Repositories\PaymentRepository;
use Atlas\Services\AuthService;
use Atlas\Services\PaymentService;
use DomainException;

final class PaymentController
{
    public function show(Request $req): void
    {
        $order = $this->order($req);
        if ($order->paymentMethod === 'cod' || $order->paymentStatus === 'paid' || $order->status === 'cancelled') {
            Response::redirect('/order/success/' . $order->orderCode);
        }

        View::render('shop/payment/show', [
            'title'    => 'Thanh toán đơn ' . $order->orderCode,
            'order'    => $order,
            'payments' => (new PaymentRepository())->listForOrder($order->id),
            'extraCss' => ['/assets/css/shop/catalog.css', '/assets/css/shop/cart.css'],
        ]);
    }

    public function simulate(Request $req): void
    {
        Csrf::verify($req);
        $order = $this->order($req);

        try {
            $payment = (new PaymentService())->simulate($order, (string) $req->input('outcome'));
        } catch (DomainException) {
            Response::redirect('/order/success/' . $order->orderCode);
        }

        if ($payment->status === 'success') {
            Session::flash('success', 'Thanh toán thành công! Mã giao dịch: ' . $payment->transactionRef);
            Response::redirect('/order/success/' . $order->orderCode);
        }

        Session::flash('error', 'Thanh toán thất bại — vui lòng thử lại.');
        Response::redirect('/payment/' . $order->orderCode);
    }

    public function success(Request $req): void
    {
        $order = $this->order($req);
        View::render('shop/payment/success', [
            'title'    => 'Đặt hàng thành công',
            'order'    => $order,
            'extraCss' => ['/assets/css/shop/catalog.css', '/assets/css/shop/cart.css'],
        ]);
    }

    private function order(Request $req): Order
    {
        $user  = (new AuthService())->currentUser();
        $order = (new OrderRepository())->findForUser((string) $req->param('code'), $user->id);
        if ($order === null) {
            Response::notFound();
        }
        return $order;
    }
}
