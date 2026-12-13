<?php
declare(strict_types=1);
?>
<?php if (!empty($featured)): ?>
<section class="shop-hero" data-slider>
    <div class="shop-hero__track" data-slider-track>
        <?php foreach ($featured as $p): ?>
            <div class="shop-hero__slide">
                <div class="shop-hero__text">
                    <span class="shop-hero__tag">Nổi bật</span>
                    <h2><?= e($p->name) ?></h2>
                    <p class="shop-hero__price"><?= money($p->price) ?></p>
                    <a href="<?= e(url('/product/' . $p->slug)) ?>" class="shop-btn shop-btn--primary">Xem chi tiết</a>
                </div>
                <img src="<?= e($p->imageUrl()) ?>" alt="<?= e($p->name) ?>" class="shop-hero__img">
            </div>
        <?php endforeach; ?>
    </div>
    <?php if (count($featured) > 1): ?>
        <button type="button" class="shop-hero__nav shop-hero__nav--prev" data-slider-prev aria-label="Trước">‹</button>
        <button type="button" class="shop-hero__nav shop-hero__nav--next" data-slider-next aria-label="Sau">›</button>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if (!empty($categories)): ?>
<section class="shop-section">
    <h2 class="shop-section__title">Danh mục</h2>
    <div class="shop-cat-grid">
        <?php foreach ($categories as $cat): ?>
            <a href="<?= e(url('/category/' . $cat->slug)) ?>" class="shop-cat-tile">
                <strong><?= e($cat->name) ?></strong>
                <?php if (!empty($cat->children)): ?>
                    <span><?= e(implode(' · ', array_map(static fn($c) => $c->name, array_slice($cat->children, 0, 3)))) ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="shop-section">
    <div class="shop-section__head">
        <h2 class="shop-section__title">Sản phẩm mới</h2>
        <a href="<?= e(url('/products')) ?>" class="shop-link">Xem tất cả →</a>
    </div>
    <?php if (empty($newest)): ?>
        <p class="shop-muted">Chưa có sản phẩm nào.</p>
    <?php else: ?>
        <div class="shop-product-grid">
            <?php foreach ($newest as $product): ?>
                <?php require __DIR__ . '/../../partials/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
