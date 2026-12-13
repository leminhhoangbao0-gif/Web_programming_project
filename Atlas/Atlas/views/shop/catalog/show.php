<?php
declare(strict_types=1);
use Atlas\Core\Csrf;
?>
<nav class="shop-breadcrumb">
    <a href="<?= e(url('/')) ?>">Trang chủ</a>
    <?php foreach ($breadcrumb as $crumb): ?>
        <span>/</span><a href="<?= e(url('/category/' . $crumb->slug)) ?>"><?= e($crumb->name) ?></a>
    <?php endforeach; ?>
    <span>/</span><span class="shop-muted"><?= e($product->name) ?></span>
</nav>

<div class="shop-pdp shop-card">
    <div class="shop-pdp__media">
        <img src="<?= e($product->imageUrl()) ?>" alt="<?= e($product->name) ?>">
    </div>
    <div class="shop-pdp__info">
        <h1><?= e($product->name) ?></h1>
        <?php if ($reviewStats['count'] > 0): ?>
            <a href="#reviews" class="shop-pdp__rating">
                <span class="shop-stars"><?= str_repeat('★', (int) round($reviewStats['average'])) . str_repeat('☆', 5 - (int) round($reviewStats['average'])) ?></span>
                <?= $reviewStats['average'] ?>/5 (<?= $reviewStats['count'] ?> đánh giá)
            </a>
        <?php endif; ?>
        <div class="shop-pdp__price"><?= money($product->price) ?></div>
        <span class="shop-stock <?= e(($product->stockQuantity <= 0 ? 'is-out' : ($product->stockQuantity <= 5 ? 'is-low' : 'is-in'))) ?>"><?= e($product->stockLabel()) ?></span>

        <?php if ($product->isInStock()): ?>
            <div class="shop-pdp__buy">
                <div class="shop-qty" data-qty>
                    <button type="button" data-qty-minus aria-label="Giảm">−</button>
                    <input type="number" id="pdpQty" value="1" min="1" max="<?= min(99, $product->stockQuantity) ?>" data-qty-input>
                    <button type="button" data-qty-plus aria-label="Tăng">+</button>
                </div>
                <button type="button" class="shop-btn shop-btn--primary shop-pdp__add"
                        data-add-to-cart data-product-id="<?= $product->id ?>" data-qty-source="#pdpQty">Thêm vào giỏ hàng</button>
            </div>
        <?php else: ?>
            <button type="button" class="shop-btn shop-btn--outline" disabled>Hết hàng</button>
        <?php endif; ?>

        <?php if ($product->description): ?>
            <div class="shop-pdp__desc">
                <h3>Mô tả</h3>
                <p><?= nl2br(e($product->description)) ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$specs = [];
foreach (preg_split('/\r\n|\r|\n/', (string) $product->specifications) ?: [] as $line) {
    $line = trim($line);
    if ($line === '') {
        continue;
    }
    $parts = explode(':', $line, 2);
    $specs[] = count($parts) === 2 ? [trim($parts[0]), trim($parts[1])] : ['', $line];
}
?>
<?php if ($specs): ?>
<section class="shop-card shop-section">
    <h2 class="shop-section__title">Thông số kỹ thuật</h2>
    <table class="shop-spec-table">
        <?php foreach ($specs as [$label, $value]): ?>
            <tr><th><?= e($label) ?></th><td><?= e($value) ?></td></tr>
        <?php endforeach; ?>
    </table>
</section>
<?php endif; ?>

<section class="shop-card shop-section" id="reviews">
    <h2 class="shop-section__title">Đánh giá sản phẩm</h2>
    <?php if ($canReview): ?>
        <form action="<?= e(url('/product/' . $product->slug . '/reviews')) ?>" method="POST" class="shop-review-form">
            <?= Csrf::field() ?>
            <?php require __DIR__ . '/../../partials/form_errors.php'; ?>
            <div class="shop-rating-input">
                <?php for ($s = 5; $s >= 1; $s--): ?>
                    <input type="radio" name="rating" id="star<?= $s ?>" value="<?= $s ?>" <?= old('rating') === (string) $s ? 'checked' : '' ?> required>
                    <label for="star<?= $s ?>" title="<?= $s ?> sao">★</label>
                <?php endfor; ?>
            </div>
            <textarea name="comment" class="shop-textarea" rows="3" maxlength="2000" placeholder="Chia sẻ cảm nhận của bạn..."><?= e(old('comment')) ?></textarea>
            <button type="submit" class="shop-btn shop-btn--primary">Gửi đánh giá</button>
        </form>
    <?php elseif ($hasReviewed): ?>
        <p class="shop-muted">Bạn đã đánh giá sản phẩm này. Cảm ơn bạn!</p>
    <?php elseif ($isLoggedIn): ?>
        <p class="shop-muted">Chỉ khách hàng đã mua và nhận sản phẩm này mới có thể đánh giá.</p>
    <?php else: ?>
        <p class="shop-muted"><a href="<?= e(url('/login', ['redirect' => '/product/' . $product->slug])) ?>" class="shop-link">Đăng nhập</a> để đánh giá sản phẩm đã mua.</p>
    <?php endif; ?>

    <?php if (empty($reviews)): ?>
        <p class="shop-muted">Chưa có đánh giá nào.</p>
    <?php else: ?>
        <ul class="shop-review-list">
            <?php foreach ($reviews as $r): ?>
                <li>
                    <div><strong><?= e($r->userName ?? '') ?></strong> <span class="shop-stars"><?= $r->stars() ?></span>
                        <span class="shop-badge-verified">Đã mua hàng</span></div>
                    <?php if ($r->comment): ?><p><?= nl2br(e($r->comment)) ?></p><?php endif; ?>
                    <span class="shop-muted"><?= e(date('d/m/Y', strtotime($r->createdAt))) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php if (!empty($related)): ?>
<section class="shop-section">
    <h2 class="shop-section__title">Sản phẩm liên quan</h2>
    <div class="shop-product-grid">
        <?php foreach ($related as $product): ?>
            <?php require __DIR__ . '/../../partials/product_card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
