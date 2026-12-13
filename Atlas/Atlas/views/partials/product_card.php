<?php
declare(strict_types=1);
?>
<article class="shop-card-product">
    <a href="<?= e(url('/product/' . $product->slug)) ?>" class="shop-card-product__media">
        <img src="<?= e($product->imageUrl()) ?>" alt="<?= e($product->name) ?>" loading="lazy">
    </a>
    <div class="shop-card-product__body">
        <span class="shop-card-product__cat"><?= e($product->categoryName ?? '') ?></span>
        <a href="<?= e(url('/product/' . $product->slug)) ?>" class="shop-card-product__name"><?= e($product->name) ?></a>
        <div class="shop-card-product__price"><?= money($product->price) ?></div>
        <span class="shop-stock <?= e(($product->stockQuantity <= 0 ? 'is-out' : ($product->stockQuantity <= 5 ? 'is-low' : 'is-in'))) ?>"><?= e($product->stockLabel()) ?></span>
        <button type="button" class="shop-btn shop-btn--primary shop-card-product__btn"
                data-add-to-cart data-product-id="<?= $product->id ?>" <?= $product->isInStock() ? '' : 'disabled' ?>>
            <?= $product->isInStock() ? 'Thêm vào giỏ' : 'Hết hàng' ?>
        </button>
    </div>
</article>
