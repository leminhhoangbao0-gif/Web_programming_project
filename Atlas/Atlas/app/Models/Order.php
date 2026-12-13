<?php
namespace Atlas\Models;

final class Order
{
    public int $id;
    public string $orderCode;
    public int $userId;
    public string $status;
    public int $subtotal;
    public int $shippingFee;
    public int $discountAmount;
    public int $taxAmount;
    public int $total;
    public string $shipName;
    public string $shipPhone;
    public string $shipAddress;
    public string $deliveryOption;
    public string $paymentMethod;
    public string $paymentStatus;
    public ?string $customerNote;
    public bool $stockDeducted;
    public ?string $confirmedAt;
    public ?string $shippedAt;
    public ?string $deliveredAt;
    public ?string $cancelledAt;
    public string $createdAt;
    public array $items = [];
    public ?string $customerName = null;
    public ?string $customerEmail = null;

    public static function fromRow(array $row): static
    {
        $o = new static();
        $o->id = (int)$row['id'];
        $o->orderCode = $row['order_code'];
        $o->userId = (int)$row['user_id'];
        $o->status = $row['status'];
        $o->subtotal = (int)$row['subtotal'];
        $o->shippingFee = (int)$row['shipping_fee'];
        $o->discountAmount = (int)$row['discount_amount'];
        $o->taxAmount = (int)$row['tax_amount'];
        $o->total = (int)$row['total'];
        $o->shipName = $row['ship_name'];
        $o->shipPhone = $row['ship_phone'];
        $o->shipAddress = $row['ship_address'];
        $o->deliveryOption = $row['delivery_option'];
        $o->paymentMethod = $row['payment_method'];
        $o->paymentStatus = $row['payment_status'];
        $o->customerNote = $row['customer_note'];
        $o->stockDeducted = (bool)$row['stock_deducted'];
        $o->confirmedAt = $row['confirmed_at'];
        $o->shippedAt = $row['shipped_at'];
        $o->deliveredAt = $row['delivered_at'];
        $o->cancelledAt = $row['cancelled_at'];
        $o->createdAt = $row['created_at'];
        $o->customerName = $row['customer_name'] ?? null;
        $o->customerEmail = $row['customer_email'] ?? null;
        return $o;
    }

    public function quantities(): array
    {
        $q = [];
        foreach ($this->items as $item) $q[$item->productId] = ($q[$item->productId] ?? 0) + $item->quantity;
        return $q;
    }
}
