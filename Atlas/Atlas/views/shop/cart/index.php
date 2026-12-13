<?php
declare(strict_types=1);
?>
<h1 class="shop-page-title">Giỏ hàng</h1>
<div class="shop-cart" data-cart-page>
    <div class="shop-card shop-cart__items">
        <div data-cart-list><p class="shop-muted">Đang tải giỏ hàng...</p></div>
    </div>
    <aside class="shop-card shop-cart__summary" data-cart-summary hidden>
        <h3>Tóm tắt</h3>
        <div class="shop-summary-row"><span>Tạm tính (<span data-cart-total-count>0</span> sản phẩm)</span><strong data-cart-subtotal>0 ₫</strong></div>
        <p class="shop-muted">Phí vận chuyển và mã giảm giá được tính ở bước thanh toán.</p>
        <a href="<?= e(url('/checkout')) ?>" class="shop-btn shop-btn--primary shop-btn--block" data-checkout-link>Tiến hành thanh toán</a>
        <a href="<?= e(url('/products')) ?>" class="shop-btn shop-btn--outline shop-btn--block">Tiếp tục mua sắm</a>
    </aside>
</div>
