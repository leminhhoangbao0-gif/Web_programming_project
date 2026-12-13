<?php
declare(strict_types=1);

namespace Atlas\Models;

final class Review
{
    public int $id;
    public int $productId;
    public int $userId;
    public int $rating;
    public ?string $comment = null;
    public string $status;
    public string $createdAt;
    public ?string $userName = null;
    public ?string $productName = null;
    public ?string $productSlug = null;

    public static function fromRow(array $row): static
    {
        $r = new static();
        $r->id          = (int) $row['id'];
        $r->productId   = (int) $row['product_id'];
        $r->userId      = (int) $row['user_id'];
        $r->rating      = (int) $row['rating'];
        $r->comment     = $row['comment'] ?? null;
        $r->status      = (string) $row['status'];
        $r->createdAt   = (string) $row['created_at'];
        $r->userName    = $row['user_name'] ?? null;
        $r->productName = $row['product_name'] ?? null;
        $r->productSlug = $row['product_slug'] ?? null;
        return $r;
    }

    public function stars(): string
    {
        return str_repeat('★', $this->rating) . str_repeat('☆', 5 - $this->rating);
    }
}
