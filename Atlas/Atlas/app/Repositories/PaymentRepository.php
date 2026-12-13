<?php
declare(strict_types=1);

namespace Atlas\Repositories;

use Atlas\Core\Database;
use Atlas\Models\Payment;
use PDO;

final class PaymentRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function create(int $orderId, string $method, int $amount, string $status = 'pending'): int
    {
        $this->db->prepare('INSERT INTO payments (order_id, method, amount, status) VALUES (?, ?, ?, ?)')
            ->execute([$orderId, $method, $amount, $status]);
        return (int) $this->db->lastInsertId();
    }

    public function latestForOrder(int $orderId): ?Payment
    {
        $stmt = $this->db->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$orderId]);
        $row = $stmt->fetch();
        return $row ? Payment::fromRow($row) : null;
    }

    public function listForOrder(int $orderId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY id');
        $stmt->execute([$orderId]);
        return array_map(static fn(array $r): Payment => Payment::fromRow($r), $stmt->fetchAll());
    }

    public function updateStatus(int $paymentId, string $status, ?string $transactionRef = null): void
    {
        $this->db->prepare('UPDATE payments SET status = ?, transaction_ref = COALESCE(?, transaction_ref) WHERE id = ?')
            ->execute([$status, $transactionRef, $paymentId]);
    }
}
