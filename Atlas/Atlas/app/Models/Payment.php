<?php
declare(strict_types=1);

namespace Atlas\Models;

final class Payment
{
    public int $id;
    public int $orderId;
    public string $method;
    public int $amount;
    public string $status;
    public ?string $transactionRef = null;
    public string $createdAt;

    public static function fromRow(array $row): static
    {
        $p = new static();
        $p->id             = (int) $row['id'];
        $p->orderId        = (int) $row['order_id'];
        $p->method         = (string) $row['method'];
        $p->amount         = (int) $row['amount'];
        $p->status         = (string) $row['status'];
        $p->transactionRef = $row['transaction_ref'] ?? null;
        $p->createdAt      = (string) $row['created_at'];
        return $p;
    }

    public function statusLabel(): string
    {
        return [
            'pending'  => 'Đang chờ',
            'success'  => 'Thành công',
            'failed'   => 'Thất bại',
            'refunded' => 'Đã hoàn tiền',
        ][$this->status] ?? $this->status;
    }
}
