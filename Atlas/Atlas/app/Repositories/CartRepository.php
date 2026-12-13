<?php
declare(strict_types=1);

namespace Atlas\Repositories;

use Atlas\Core\Database;
use PDO;

final class CartRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function getOrCreateCartId(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT id FROM carts WHERE user_id = ?');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }

        $this->db->prepare('INSERT IGNORE INTO carts (user_id) VALUES (?)')->execute([$userId]);
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function lock(int $cartId): void
    {
        $this->db->prepare('SELECT id FROM carts WHERE id = ? FOR UPDATE')->execute([$cartId]);
    }

    public function items(int $cartId): array
    {
        $stmt = $this->db->prepare('SELECT product_id, quantity FROM cart_items WHERE cart_id = ? ORDER BY id');
        $stmt->execute([$cartId]);
        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[(int) $row['product_id']] = (int) $row['quantity'];
        }
        return $result;
    }

    public function setQuantity(int $cartId, int $productId, int $qty): void
    {
        if ($qty <= 0) {
            $this->db->prepare('DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?')->execute([$cartId, $productId]);
        } else {
            $this->db->prepare(
                'INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)'
            )->execute([$cartId, $productId, $qty]);
        }
        $this->db->prepare('UPDATE carts SET updated_at = NOW() WHERE id = ?')->execute([$cartId]);
    }

    public function clear(int $cartId): void
    {
        $this->db->prepare('DELETE FROM cart_items WHERE cart_id = ?')->execute([$cartId]);
    }
}
