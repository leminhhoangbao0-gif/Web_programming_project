<?php
declare(strict_types=1);
use Atlas\Core\Csrf;

$cart      = $summary['cart'];
$addresses = $summary['addresses'];
$oldAddr   = old('address_id', '');
$defaultId = '';
foreach ($addresses as $a) {
    if ($a->isDefault) {
        $defaultId = (string) $a->id;
    }
}
if ($defaultId === '' && $addresses) {
    $defaultId = (string) $addresses[0]->id;
}
$selectedAddr = $oldAddr !== '' ? $oldAddr : ($defaultId !== '' ? $defaultId : 'new');
$selectedPay  = old('payment_method', 'cod');
?>
<h1 class="shop-page-title">Thanh toán</h1>
<?php require __DIR__ . '/../../partials/form_errors.php'; ?>

<div class="shop-checkout">
    <form action="<?= e(url('/checkout')) ?>" method="POST" class="shop-checkout__form" id="checkoutForm" data-checkout-form>
        <?= Csrf::field() ?>

        <section class="shop-card">
            <h3>1. Địa chỉ giao hàng</h3>
            <?php foreach ($addresses as $a): ?>
                <label class="shop-option">
                    <input type="radio" name="address_id" value="<?= $a->id ?>" <?= $selectedAddr === (string) $a->id ? 'checked' : '' ?> data-address-radio>
                    <span><strong><?= e($a->recipientName) ?></strong> — <?= e($a->phone) ?><?= $a->isDefault ? ' <span class="shop-badge-default">Mặc định</span>' : '' ?><br>
                        <span class="shop-muted"><?= e($a->fullText()) ?></span></span>
                </label>
            <?php endforeach; ?>
            <label class="shop-option">
                <input type="radio" name="address_id" value="new" <?= $selectedAddr === 'new' ? 'checked' : '' ?> data-address-radio>
                <span><strong>Nhập địa chỉ mới</strong></span>
            </label>

            <div class="shop-new-address" data-new-address <?= $selectedAddr === 'new' ? '' : 'hidden' ?>>
                <div class="shop-address-grid">
                    <div class="shop-form-group">
                        <label class="shop-label">Tên người nhận *</label>
                        <input type="text" name="recipient_name" class="shop-input" value="<?= e(old('recipient_name', $user->fullName)) ?>">
                    </div>
                    <div class="shop-form-group">
                        <label class="shop-label">Số điện thoại *</label>
                        <input type="text" name="phone" class="shop-input" value="<?= e(old('phone', $user->phone ?? '')) ?>">
                    </div>
                </div>
                <div class="shop-form-group">
                    <label class="shop-label">Địa chỉ (số nhà, đường) *</label>
                    <input type="text" name="address_line" class="shop-input" value="<?= e(old('address_line')) ?>">
                </div>
                <div class="shop-address-grid-3">
                    <div class="shop-form-group"><label class="shop-label">Phường/Xã</label><input type="text" name="ward" class="shop-input" value="<?= e(old('ward')) ?>"></div>
                    <div class="shop-form-group"><label class="shop-label">Quận/Huyện</label><input type="text" name="district" class="shop-input" value="<?= e(old('district')) ?>"></div>
                    <div class="shop-form-group"><label class="shop-label">Tỉnh/Thành phố *</label><input type="text" name="city" class="shop-input" value="<?= e(old('city')) ?>"></div>
                </div>
                <label><input type="checkbox" name="save_address" value="1" checked> Lưu vào sổ địa chỉ</label>
            </div>
        </section>

        <section class="shop-card">
            <h3>2. Hình thức giao hàng</h3>
            <label class="shop-option">
                <input type="radio" name="delivery_option" value="standard" checked>
                <span><strong>Giao hàng tiêu chuẩn</strong> (3–5 ngày) — <?= money($summary['shipping_fee']) ?></span>
            </label>
        </section>

        <section class="shop-card">
            <h3>3. Phương thức thanh toán</h3>
            <?php foreach ($methods as $code => $label): ?>
                <label class="shop-option">
                    <input type="radio" name="payment_method" value="<?= e($code) ?>" <?= $selectedPay === $code ? 'checked' : '' ?>>
                    <span><?= e($label) ?></span>
                </label>
            <?php endforeach; ?>
            <div class="shop-form-group">
                <label class="shop-label">Ghi chú cho đơn hàng</label>
                <textarea name="customer_note" class="shop-textarea" rows="2" maxlength="500"><?= e(old('customer_note')) ?></textarea>
            </div>
        </section>
    </form>

    <aside class="shop-card shop-checkout__summary">
        <h3>Đơn hàng (<?= $cart->count() ?> sản phẩm)</h3>
        <?php if ($cart->notices): ?>
            <div class="shop-alert shop-alert--warning"><?php foreach ($cart->notices as $n): ?><div><?= e($n) ?></div><?php endforeach; ?></div>
        <?php endif; ?>
        <ul class="shop-summary-items">
            <?php foreach ($cart->items as $item): ?>
                <li>
                    <img src="<?= e($item->product->imageUrl()) ?>" alt="">
                    <span><?= e($item->product->name) ?> <span class="shop-muted">× <?= $item->quantity ?></span></span>
                    <strong><?= money($item->lineTotal()) ?></strong>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="shop-summary-row"><span>Tạm tính</span><span><?= money($summary['subtotal']) ?></span></div>
        <div class="shop-summary-row"><span>Phí vận chuyển</span><span><?= money($summary['shipping_fee']) ?></span></div>
        <?php if ($summary['discount'] > 0): ?>
            <div class="shop-summary-row shop-text-success"><span>Giảm giá</span><span>−<?= money($summary['discount']) ?></span></div>
        <?php endif; ?>
        <div class="shop-summary-row shop-summary-row--total"><span>Tổng cộng</span><strong><?= money($summary['total']) ?></strong></div>

        <button type="submit" form="checkoutForm" class="shop-btn shop-btn--primary shop-btn--block" data-place-order>Đặt hàng</button>
        <a href="<?= e(url('/cart')) ?>" class="shop-btn shop-btn--outline shop-btn--block">Quay lại giỏ hàng</a>
    </aside>
</div>
<script>
    document.querySelectorAll('[data-address-radio]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.querySelector('[data-new-address]').hidden = this.value !== 'new';
        });
    });
    document.querySelector('[data-checkout-form]').addEventListener('submit', function () {
        var btn = document.querySelector('[data-place-order]');
        btn.disabled = true;
        btn.textContent = 'Đang đặt hàng...';
    });
</script>
