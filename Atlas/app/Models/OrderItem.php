<?php
namespace Atlas\Models;

final class OrderItem
{
    public int $id;
    public int $orderId;
    public int $productId;
    public string $productName;
    public int $unitPrice;
    public int $quantity;
    public int $lineTotal;

    public static function fromRow(array $row): static
    {
        $i = new static();
        $i->id = (int)$row['id'];
        $i->orderId = (int)$row['order_id'];
        $i->productId = (int)$row['product_id'];
        $i->productName = $row['product_name'];
        $i->unitPrice = (int)$row['unit_price'];
        $i->quantity = (int)$row['quantity'];
        $i->lineTotal = (int)$row['line_total'];
        return $i;
    }
}
