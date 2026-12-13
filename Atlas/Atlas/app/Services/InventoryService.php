<?php
namespace Atlas\Services;

use Atlas\Core\Database;
use Atlas\Models\Order;
use Atlas\Repositories\OrderRepository;

final class InventoryService
{
    public function adjust(int $productId, int $delta, int $adminId, string $note, string $reason = 'manual'): int
    {
        return Database::transaction(function (\PDO $pdo) use ($productId, $delta, $adminId, $note, $reason) {
            $st = $pdo->prepare('SELECT stock_quantity FROM products WHERE id = ? FOR UPDATE');
            $st->execute([$productId]);
            $current = $st->fetchColumn();
            if ($current === false) throw new \DomainException('PRODUCT_NOT_FOUND');
            $new = (int)$current + $delta;
            if ($new < 0) throw new \DomainException('NEGATIVE_STOCK');
            $pdo->prepare('UPDATE products SET stock_quantity = ? WHERE id = ?')->execute([$new, $productId]);
            $pdo->prepare('INSERT INTO stock_movements (product_id, change_qty, reason, admin_id, note) VALUES (?,?,?,?,?)')
                ->execute([$productId, $delta, $reason, $adminId, $note ?: null]);
            return $new;
        });
    }

    public function findShortages(array $quantities, bool $lockRows = false): array
    {
        if (!$quantities) return [];
        $ids = array_keys($quantities);
        $st = Database::connection()->prepare('SELECT id, stock_quantity FROM products WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')'
            . ' AND status = \'active\' AND deleted_at IS NULL' . ($lockRows ? ' FOR UPDATE' : ''));
        $st->execute($ids);
        $stock = array_column($st->fetchAll(), 'stock_quantity', 'id');
        $short = [];
        foreach ($quantities as $pid => $qty) {
            $available = (int)($stock[$pid] ?? 0);
            if ($available < $qty) $short[$pid] = $available;
        }
        return $short;
    }

    public function deductForOrder(Order $order): void
    {
        if ($order->stockDeducted) return;
        $pdo = Database::connection();
        foreach ($order->quantities() as $pid => $qty) {
            $st = $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ? AND stock_quantity >= ?');
            $st->execute([$qty, $pid, $qty]);
            if ($st->rowCount() === 0) throw new \DomainException('INSUFFICIENT_STOCK');
            $pdo->prepare('INSERT INTO stock_movements (product_id, change_qty, reason, order_id) VALUES (?,?,\'order_confirmed\',?)')
                ->execute([$pid, -$qty, $order->id]);
        }
        (new OrderRepository())->setStockDeducted($order->id, true);
    }

    public function restoreForOrder(Order $order, int $actorId): void
    {
        if (!$order->stockDeducted) return;
        $pdo = Database::connection();
        foreach ($order->quantities() as $pid => $qty) {
            $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?')->execute([$qty, $pid]);
            $pdo->prepare('INSERT INTO stock_movements (product_id, change_qty, reason, order_id, admin_id) VALUES (?,?,\'order_cancelled\',?,?)')
                ->execute([$pid, $qty, $order->id, $actorId]);
        }
        (new OrderRepository())->setStockDeducted($order->id, false);
    }

    public function history(int $productId): array
    {
        $st = Database::connection()->prepare('SELECT m.*, o.order_code, u.full_name AS admin_name FROM stock_movements m
            LEFT JOIN orders o ON o.id = m.order_id LEFT JOIN users u ON u.id = m.admin_id WHERE m.product_id = ? ORDER BY m.id DESC');
        $st->execute([$productId]);
        return $st->fetchAll();
    }
}
