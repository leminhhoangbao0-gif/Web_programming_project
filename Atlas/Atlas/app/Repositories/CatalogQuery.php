<?php
declare(strict_types=1);

namespace Atlas\Repositories;

use Atlas\Core\Database;
use Atlas\Models\Product;
use PDO;

final class CatalogQuery
{
    private const SELECT = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
                            FROM products p JOIN categories c ON c.id = p.category_id';
    private const PUBLIC = "p.status = 'active' AND p.deleted_at IS NULL AND c.is_active = 1";
    private const SORTS = [
        'newest'     => 'p.created_at DESC, p.id DESC',
        'price_asc'  => 'p.price ASC, p.id DESC',
        'price_desc' => 'p.price DESC, p.id DESC',
        'name_asc'   => 'p.name ASC',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function search(array $filters, int $page, int $perPage = 12): array
    {
        $where  = [self::PUBLIC];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(p.name LIKE :q OR p.description LIKE :q2)';
            $params['q']  = '%' . $q . '%';
            $params['q2'] = '%' . $q . '%';
        }
        if ((int) ($filters['category_id'] ?? 0) > 0) {
            $in = [];
            foreach ((new CategoryRepository())->descendantIds((int) $filters['category_id']) as $i => $cid) {
                $in[] = ':cat' . $i;
                $params['cat' . $i] = $cid;
            }
            $where[] = 'p.category_id IN (' . implode(',', $in) . ')';
        }
        if (($filters['price_min'] ?? '') !== '' && is_numeric($filters['price_min'])) {
            $where[] = 'p.price >= :price_min';
            $params['price_min'] = (int) $filters['price_min'];
        }
        if (($filters['price_max'] ?? '') !== '' && is_numeric($filters['price_max'])) {
            $where[] = 'p.price <= :price_max';
            $params['price_max'] = (int) $filters['price_max'];
        }
        if (!empty($filters['in_stock'])) {
            $where[] = 'p.stock_quantity > 0';
        }

        $whereSql = ' WHERE ' . implode(' AND ', $where);
        $count = $this->db->prepare('SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id' . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $order  = self::SORTS[$filters['sort'] ?? 'newest'] ?? self::SORTS['newest'];
        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(self::SELECT . $whereSql . " ORDER BY $order LIMIT $perPage OFFSET $offset");
        $stmt->execute($params);

        return [
            'items' => array_map(static fn(array $r): Product => Product::fromRow($r), $stmt->fetchAll()),
            'total' => $total,
        ];
    }

    public function findPublicBySlug(string $slug): ?Product
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE p.slug = ? AND ' . self::PUBLIC);
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row ? Product::fromRow($row) : null;
    }

    public function featured(int $limit = 8): array
    {
        return $this->list('p.is_featured = 1', 'p.updated_at DESC', $limit);
    }

    public function newest(int $limit = 8): array
    {
        return $this->list('1 = 1', 'p.created_at DESC, p.id DESC', $limit);
    }

    public function related(Product $p, int $limit = 4): array
    {
        return $this->list('p.category_id = ' . $p->categoryId . ' AND p.id <> ' . $p->id, 'RAND()', $limit);
    }

    private function list(string $condition, string $order, int $limit): array
    {
        $limit = max(1, $limit);
        $sql = self::SELECT . ' WHERE ' . self::PUBLIC . " AND $condition ORDER BY $order LIMIT $limit";
        return array_map(static fn(array $r): Product => Product::fromRow($r), $this->db->query($sql)->fetchAll());
    }
}
