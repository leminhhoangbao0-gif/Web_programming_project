<?php
namespace Atlas\Services;

use Atlas\Core\Database;
use Atlas\Models\{Order, OrderStatus};
use Atlas\Repositories\OrderRepository;

final class OrderService
{
    private OrderRepository $orders;
    private InventoryService $inventory;

    public function __construct()
    {
        $this->orders = new OrderRepository();
        $this->inventory = new InventoryService();
    }

    public function transition(int $orderId, string $to, int $actorUserId, ?string $note = null): Order
    {
        Database::transaction(function () use ($orderId, $to, $actorUserId, $note) {
            $order = $this->orders->lockForUpdate($orderId);
            if (!$order) throw new \DomainException('ORDER_NOT_FOUND');
            if (!OrderStatus::canTransition($order->status, $to)) throw new \DomainException('INVALID_TRANSITION');

            if ($to === OrderStatus::CONFIRMED) {
                if ($this->inventory->findShortages($order->quantities(), true)) throw new \DomainException('INSUFFICIENT_STOCK');
                $this->inventory->deductForOrder($order);
            }
            if ($to === OrderStatus::CANCELLED) {
                $this->inventory->restoreForOrder($order, $actorUserId);
                if ($order->paymentStatus === 'paid') $this->orders->setPaymentStatus($order->id, 'refunded');
            }
            if ($to === OrderStatus::DELIVERED && $order->paymentMethod === 'cod') {
                $this->orders->setPaymentStatus($order->id, 'paid');
            }
            $this->orders->updateStatus($order->id, $to, $actorUserId, $note);
        });
        return $this->orders->findById($orderId);
    }

    public function cancelByCustomer(string $orderCode, int $userId): Order
    {
        $order = $this->orders->findForUser($orderCode, $userId);
        if (!$order) throw new \DomainException('ORDER_NOT_FOUND');
        if ($order->status !== OrderStatus::PENDING) throw new \DomainException('INVALID_TRANSITION');
        return $this->transition($order->id, OrderStatus::CANCELLED, $userId, 'Cancelled by customer');
    }
}
