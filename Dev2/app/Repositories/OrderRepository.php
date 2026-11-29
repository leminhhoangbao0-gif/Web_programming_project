<?php
namespace Atlas\Repositories;

use Atlas\Core\Database;
use Atlas\Models\{Order, OrderItem, OrderStatus};

final class OrderRepository
{
    private const SELECT = 'SELECT o.*, u.full_name AS customer_name, u.email AS customer_email FROM orders o JOIN users u ON u.id = o.user_id';

    public function create(array $order, array $items): int
    {
        $pdo = Database::connection();
        $cols = ['user_id', 'subtotal', 'shipping_fee', 'discount_amount', 'tax_amount', 'total', 'ship_name', 'ship_phone',
                 'ship_address', 'delivery_option', 'payment_method', 'customer_note'];
        $st = $pdo->prepare('INSERT INTO orders (order_code, status, ' . implode(',', $cols) . ') VALUES (?, ?, ' . rtrim(str_repeat('?,', count($cols)), ',') . ')');
        $st->execute(['TMP' . bin2hex(random_bytes(6)), OrderStatus::PENDING, ...array_map(fn($c) => $order[$c] ?? null, $cols)]);
        $id = (int)$pdo->lastInsertId();
        $code = 'ATL' . date('ymd') . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
        $pdo->prepare('UPDATE orders SET order_code = ? WHERE id = ?')->execute([$code, $id]);

        $st = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total) VALUES (?,?,?,?,?,?)');
        foreach ($items as $it) {
            $st->execute([$id, $it['product_id'], $it['product_name'], $it['unit_price'], $it['quantity'], $it['line_total']]);
        }
        $pdo->prepare('INSERT INTO order_status_history (order_id, from_status, to_status, changed_by, note) VALUES (?, NULL, ?, ?, ?)')
            ->execute([$id, OrderStatus::PENDING, $order['user_id'], 'Order placed']);
        return $id;
    }

    private function one(string $where, array $args, bool $withItems, string $suffix = ''): ?Order
    {
        $st = Database::connection()->prepare(self::SELECT . " WHERE $where $suffix");
        $st->execute($args);
        $row = $st->fetch();
        if (!$row) return null;
        $order = Order::fromRow($row);
        if ($withItems) $order->items = $this->items($order->id);
        return $order;
    }

    private function items(int $orderId): array
    {
        $st = Database::connection()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
        $st->execute([$orderId]);
        return array_map([OrderItem::class, 'fromRow'], $st->fetchAll());
    }

    public function findById(int $id, bool $withItems = true): ?Order { return $this->one('o.id = ?', [$id], $withItems); }
    public function findByCode(string $code, bool $withItems = true): ?Order { return $this->one('o.order_code = ?', [$code], $withItems); }
    public function findForUser(string $code, int $userId): ?Order { return $this->one('o.order_code = ? AND o.user_id = ?', [$code, $userId], true); }
    public function lockForUpdate(int $id): ?Order { return $this->one('o.id = ?', [$id], true, 'FOR UPDATE'); }

    public function listByUser(int $userId, int $page, int $perPage = 10): array
    {
        return $this->search(['o.user_id = ?'], [$userId], $page, $perPage);
    }

    public function adminSearch(array $filters, int $page, int $perPage = 20): array
    {
        $where = [];
        $args = [];
        if (in_array($filters['status'] ?? '', OrderStatus::all(), true)) { $where[] = 'o.status = ?'; $args[] = $filters['status']; }
        if (!empty($filters['date_from'])) { $where[] = 'o.created_at >= ?'; $args[] = $filters['date_from'] . ' 00:00:00'; }
        if (!empty($filters['date_to'])) { $where[] = 'o.created_at <= ?'; $args[] = $filters['date_to'] . ' 23:59:59'; }
        if (!empty($filters['user_id'])) { $where[] = 'o.user_id = ?'; $args[] = (int)$filters['user_id']; }
        if (!empty($filters['code'])) { $where[] = 'o.order_code LIKE ?'; $args[] = '%' . $filters['code'] . '%'; }
        if (!empty($filters['q'])) { $where[] = '(u.full_name LIKE ? OR u.email LIKE ?)'; $args[] = '%' . $filters['q'] . '%'; $args[] = '%' . $filters['q'] . '%'; }
        return $this->search($where, $args, $page, $perPage);
    }

    private function search(array $where, array $args, int $page, int $perPage): array
    {
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $pdo = Database::connection();
        $st = $pdo->prepare('SELECT COUNT(*) FROM orders o JOIN users u ON u.id = o.user_id' . $whereSql);
        $st->execute($args);
        $total = (int)$st->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);
        $st = $pdo->prepare(self::SELECT . $whereSql . " ORDER BY o.id DESC LIMIT $perPage OFFSET $offset");
        $st->execute($args);
        return ['items' => array_map([Order::class, 'fromRow'], $st->fetchAll()), 'total' => $total];
    }

    public function updateStatus(int $id, string $to, ?int $changedBy, ?string $note): void
    {
        $pdo = Database::connection();
        $from = $pdo->prepare('SELECT status FROM orders WHERE id = ?');
        $from->execute([$id]);
        $fromStatus = $from->fetchColumn();
        $timeCol = [OrderStatus::CONFIRMED => 'confirmed_at', OrderStatus::SHIPPING => 'shipped_at',
                    OrderStatus::DELIVERED => 'delivered_at', OrderStatus::CANCELLED => 'cancelled_at'][$to] ?? null;
        $pdo->prepare('UPDATE orders SET status = ?' . ($timeCol ? ", $timeCol = NOW()" : '') . ' WHERE id = ?')->execute([$to, $id]);
        $pdo->prepare('INSERT INTO order_status_history (order_id, from_status, to_status, changed_by, note) VALUES (?,?,?,?,?)')
            ->execute([$id, $fromStatus, $to, $changedBy, $note ?: null]);
    }

    public function setPaymentStatus(int $id, string $paymentStatus): void
    {
        Database::connection()->prepare('UPDATE orders SET payment_status = ? WHERE id = ?')->execute([$paymentStatus, $id]);
    }

    public function setStockDeducted(int $id, bool $value): void
    {
        Database::connection()->prepare('UPDATE orders SET stock_deducted = ? WHERE id = ?')->execute([(int)$value, $id]);
    }

    public function history(int $orderId): array
    {
        $st = Database::connection()->prepare('SELECT from_status, to_status, note, created_at FROM order_status_history WHERE order_id = ? ORDER BY id');
        $st->execute([$orderId]);
        return $st->fetchAll();
    }
}
