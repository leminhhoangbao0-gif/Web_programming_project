<?php
declare(strict_types=1);

namespace Atlas\Models;

final class Cart
{
    public ?int $id = null;
    public ?int $userId = null;
    public array $items = [];
    public array $notices = [];

    public function subtotal(): int
    {
        return array_sum(array_map(static fn(CartItem $i): int => $i->lineTotal(), $this->items));
    }

    public function count(): int
    {
        return array_sum(array_map(static fn(CartItem $i): int => $i->quantity, $this->items));
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function quantities(): array
    {
        $result = [];
        foreach ($this->items as $item) {
            $result[$item->productId] = $item->quantity;
        }
        return $result;
    }

    public function toArray(): array
    {
        $items = [];
        foreach ($this->items as $item) {
            $p = $item->product;
            $items[] = [
                'product_id' => $item->productId,
                'name'       => $p?->name ?? '',
                'slug'       => $p?->slug ?? '',
                'url'        => $p ? url('/product/' . $p->slug) : '',
                'image_url'  => $p?->imageUrl() ?? '',
                'unit_price' => $p?->price ?? 0,
                'quantity'   => $item->quantity,
                'line_total' => $item->lineTotal(),
                'stock'      => $p?->stockQuantity ?? 0,
                'adjusted'   => $item->adjusted,
            ];
        }

        return [
            'items'    => $items,
            'subtotal' => $this->subtotal(),
            'count'    => $this->count(),
            'notices'  => array_values($this->notices),
        ];
    }
}
