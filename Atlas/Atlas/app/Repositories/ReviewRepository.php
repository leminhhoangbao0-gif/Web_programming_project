<?php
declare(strict_types=1);

namespace Atlas\Repositories;

use Atlas\Core\Database;
use Atlas\Models\Review;
use PDO;

final class ReviewRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function canReview(int $userId, int $productId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT EXISTS (
                SELECT 1 FROM orders o JOIN order_items oi ON oi.order_id = o.id
                WHERE o.user_id = ? AND oi.product_id = ? AND o.status = 'delivered'
             )"
        );
        $stmt->execute([$userId, $productId]);
        return (bool) $stmt->fetchColumn();
    }

    public function findByUserAndProduct(int $userId, int $productId): ?Review
    {
        $stmt = $this->db->prepare('SELECT * FROM reviews WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$userId, $productId]);
        $row = $stmt->fetch();
        return $row ? Review::fromRow($row) : null;
    }

    public function create(int $productId, int $userId, int $rating, ?string $comment): int
    {
        $this->db->prepare('INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)')
            ->execute([$productId, $userId, $rating, ($comment ?? '') !== '' ? $comment : null]);
        return (int) $this->db->lastInsertId();
    }

    public function listVisibleForProduct(int $productId, int $limit = 20): array
    {
        $limit = max(1, $limit);
        $stmt = $this->db->prepare(
            "SELECT r.*, u.full_name AS user_name FROM reviews r JOIN users u ON u.id = r.user_id
             WHERE r.product_id = ? AND r.status = 'visible' ORDER BY r.created_at DESC LIMIT $limit"
        );
        $stmt->execute([$productId]);
        return array_map(static fn(array $r): Review => Review::fromRow($r), $stmt->fetchAll());
    }

    public function stats(int $productId): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS cnt, COALESCE(AVG(rating), 0) AS avg_rating FROM reviews WHERE product_id = ? AND status = 'visible'"
        );
        $stmt->execute([$productId]);
        $row = $stmt->fetch();
        return ['count' => (int) $row['cnt'], 'average' => round((float) $row['avg_rating'], 1)];
    }

    public function adminList(array $filters, int $page, int $perPage = 20): array
    {
        $where  = [];
        $params = [];
        if (in_array($filters['status'] ?? '', ['visible', 'hidden'], true)) {
            $where[] = 'r.status = :status';
            $params['status'] = $filters['status'];
        }
        if ((int) ($filters['rating'] ?? 0) > 0) {
            $where[] = 'r.rating = :rating';
            $params['rating'] = (int) $filters['rating'];
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $count = $this->db->prepare('SELECT COUNT(*) FROM reviews r' . $whereSql);
        $count->execute($params);

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(
            'SELECT r.*, u.full_name AS user_name, p.name AS product_name, p.slug AS product_slug
             FROM reviews r JOIN users u ON u.id = r.user_id JOIN products p ON p.id = r.product_id'
            . $whereSql . " ORDER BY r.created_at DESC LIMIT $perPage OFFSET $offset"
        );
        $stmt->execute($params);

        return [
            'items' => array_map(static fn(array $r): Review => Review::fromRow($r), $stmt->fetchAll()),
            'total' => (int) $count->fetchColumn(),
        ];
    }

    public function setStatus(int $id, string $status): void
    {
        $this->db->prepare('UPDATE reviews SET status = ? WHERE id = ?')
            ->execute([$status === 'hidden' ? 'hidden' : 'visible', $id]);
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]);
    }
}
