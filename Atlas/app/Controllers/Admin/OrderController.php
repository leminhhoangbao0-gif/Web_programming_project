<?php
namespace Atlas\Controllers\Admin;

use Atlas\Core\{Csrf, Paginator, Request, Response, Session, View};
use Atlas\Models\OrderStatus;
use Atlas\Repositories\{OrderRepository, PaymentRepository};
use Atlas\Services\{AuthService, OrderService};

final class OrderController
{
    public function index(Request $r): void
    {
        $filters = array_intersect_key($_GET, array_flip(['status', 'date_from', 'date_to', 'code', 'q']));
        $page = max(1, (int)$r->query('page', 1));
        $result = (new OrderRepository())->adminSearch($filters, $page);
        View::render('admin/orders/index', [
            'orders' => $result['items'], 'filters' => $filters, 'paginator' => new Paginator($result['total'], $page, 20),
        ], 'admin');
    }

    public function show(Request $r): void
    {
        $repo = new OrderRepository();
        $order = $repo->findById((int)$r->param('id')) ?? Response::notFound();
        View::render('admin/orders/show', [
            'order' => $order, 'history' => $repo->history($order->id),
            'payments' => (new PaymentRepository())->listForOrder($order->id), 'next' => OrderStatus::allowedNext($order->status),
        ], 'admin');
    }

    public function updateStatus(Request $r): void
    {
        Csrf::verify($r);
        $id = (int)$r->param('id');
        try {
            $order = (new OrderService())->transition($id, (string)$r->input('to'), (new AuthService())->currentUser()->id, $r->input('note'));
            Session::flash('success', 'Order is now ' . OrderStatus::label($order->status) . '.');
        } catch (\DomainException $e) {
            Session::flash('error', error_message($e->getMessage()));
        }
        Response::redirect("/admin/orders/$id");
    }
}
