<?php
declare(strict_types=1);

$query = array_filter([
    'q'         => $filters['q'],
    'price_min' => $filters['price_min'],
    'price_max' => $filters['price_max'],
    'sort'      => $filters['sort'] !== 'newest' ? $filters['sort'] : '',
    'in_stock'  => $filters['in_stock'],
    'category'  => $category ? '' : $filters['category'],
]);
$renderTree = function (array $nodes) use (&$renderTree, $activeCategory, $query): void {
    echo '<ul class="shop-filter-tree">';
    foreach ($nodes as $node) {
        $q = $query;
        unset($q['category']);
        echo '<li><a href="' . e(url('/category/' . $node->slug, $q)) . '" class="' . ($node->id === $activeCategory ? 'is-active' : '') . '">' . e($node->name) . '</a>';
        if (!empty($node->children)) {
            $renderTree($node->children);
        }
        echo '</li>';
    }
    echo '</ul>';
};
?>
<?php if (!empty($breadcrumb)): ?>
    <nav class="shop-breadcrumb">
        <a href="<?= e(url('/')) ?>">Trang chủ</a>
        <?php foreach ($breadcrumb as $crumb): ?>
            <span>/</span><a href="<?= e(url('/category/' . $crumb->slug)) ?>"><?= e($crumb->name) ?></a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>

<div class="shop-catalog">
    <aside class="shop-catalog__filters shop-card">
        <h3>Danh mục</h3>
        <a href="<?= e(url('/products', array_diff_key($query, ['category' => 1]))) ?>" class="shop-filter-all <?= $activeCategory ? '' : 'is-active' ?>">Tất cả sản phẩm</a>
        <?php $renderTree($categoryTree); ?>

        <form method="GET" action="<?= e(url($basePath)) ?>" class="shop-filter-form" data-filter-form>
            <?php if ($filters['q'] !== ''): ?><input type="hidden" name="q" value="<?= e($filters['q']) ?>"><?php endif; ?>
            <?php if ($filters['sort'] !== 'newest'): ?><input type="hidden" name="sort" value="<?= e($filters['sort']) ?>"><?php endif; ?>
            <?php if (!$category && $filters['category'] !== ''): ?><input type="hidden" name="category" value="<?= e($filters['category']) ?>"><?php endif; ?>
            <h3>Khoảng giá</h3>
            <div class="shop-filter-price">
                <input type="number" name="price_min" class="shop-input" placeholder="Từ" min="0" step="10000" value="<?= e($filters['price_min']) ?>">
                <input type="number" name="price_max" class="shop-input" placeholder="Đến" min="0" step="10000" value="<?= e($filters['price_max']) ?>">
            </div>
            <label class="shop-filter-check"><input type="checkbox" name="in_stock" value="1" <?= $filters['in_stock'] ? 'checked' : '' ?>> Chỉ hiện sản phẩm còn hàng</label>
            <button type="submit" class="shop-btn shop-btn--primary">Áp dụng</button>
            <a href="<?= e(url($basePath)) ?>" class="shop-btn shop-btn--outline">Xóa lọc</a>
        </form>
    </aside>

    <section class="shop-catalog__main">
        <div class="shop-catalog__bar">
            <div>
                <h1 class="shop-catalog__title"><?= e($title) ?></h1>
                <span class="shop-muted"><?= $paginator->total() ?> sản phẩm</span>
            </div>
            <form method="GET" action="<?= e(url($basePath)) ?>">
                <?php foreach ($query as $k => $v): ?>
                    <?php if ($k !== 'sort'): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e((string) $v) ?>"><?php endif; ?>
                <?php endforeach; ?>
                <select name="sort" class="shop-select" data-auto-submit>
                    <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                    <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Giá thấp → cao</option>
                    <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Giá cao → thấp</option>
                    <option value="name_asc" <?= $filters['sort'] === 'name_asc' ? 'selected' : '' ?>>Tên A → Z</option>
                </select>
            </form>
        </div>

        <?php if (empty($products)): ?>
            <div class="shop-card shop-empty">
                <p>Không có sản phẩm nào phù hợp với tìm kiếm của bạn.</p>
                <a href="<?= e(url('/products')) ?>" class="shop-btn shop-btn--outline">Xóa bộ lọc</a>
            </div>
        <?php else: ?>
            <div class="shop-product-grid">
                <?php foreach ($products as $product): ?>
                    <?php require __DIR__ . '/../../partials/product_card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?php $paginationPath = $basePath; $paginationQuery = $query; require __DIR__ . '/../../partials/pagination.php'; ?>
        <?php endif; ?>
    </section>
</div>
