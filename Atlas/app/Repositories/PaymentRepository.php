<?php
declare(strict_types=1);
namespace Atlas\Repositories;
use Atlas\Core\Database;
final class PaymentRepository {
    public function listForOrder(int $orderId): array {
        try {
            $st=Database::connection()->prepare('SELECT id, amount, status, provider AS transaction_ref, created_at FROM payments WHERE order_id=? ORDER BY id DESC');
            $st->execute([$orderId]); return array_map(function($r){$o=(object)$r;$o->transactionRef=$r['transaction_ref'];$o->createdAt=$r['created_at'];return $o;},$st->fetchAll());
        } catch(\Throwable $e) { return []; }
    }
}
