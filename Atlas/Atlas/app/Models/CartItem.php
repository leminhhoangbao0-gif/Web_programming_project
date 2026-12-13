<?php
declare(strict_types=1);

namespace Atlas\Models;

final class CartItem
{
    public int $productId;
    public int $quantity;
    public ?Product $product = null;
    public bool $adjusted = false;

    public function __construct(int $productId = 0, int $quantity = 0, ?Product $product = null)
    {
        $this->productId = $productId;
        $this->quantity  = $quantity;
        $this->product   = $product;
    }

    public function lineTotal(): int
    {
        return $this->product !== null ? $this->product->price * $this->quantity : 0;
    }
}
