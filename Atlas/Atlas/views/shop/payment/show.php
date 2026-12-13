<?php
declare(strict_types=1);
use Atlas\Core\Csrf;

$isQr = $order->paymentMethod === 'bank_qr';
$failedCount = count(array_filter($payments, static fn($p) => $p->status === 'failed'));
?>
<div class="shop-payment shop-card">
    <h1><?= $isQr ? 'Chuyển khoản / Quét mã QR' : 'Ví điện tử Atlas Pay (mô phỏng)' ?></h1>
    <p class="shop-muted">Đây là cổng thanh toán mô phỏng — không có giao dịch thật nào được thực hiện.</p>

    <div class="shop-payment__amount">
        <span>Số tiền cần thanh toán</span>
        <strong><?= money($order->total) ?></strong>
        <span>Đơn hàng <?= e($order->orderCode) ?></span>
    </div>

    <?php if ($isQr): ?>
        <div class="shop-payment__qr">
            <img src="<?= e(url('/assets/img/mock-qr.svg')) ?>" alt="Mã QR mô phỏng">
            <dl>
                <dt>Ngân hàng</dt><dd>Atlas Demo Bank</dd>
                <dt>Số tài khoản</dt><dd>0123 456 789</dd>
                <dt>Chủ tài khoản</dt><dd>CONG TY ATLAS STORE</dd>
                <dt>Nội dung CK</dt><dd><strong><?= e($order->orderCode) ?></strong></dd>
            </dl>
        </div>
    <?php else: ?>
        <div class="shop-payment__wallet">
            <div class="shop-payment__wallet-logo">Atlas<span>Pay</span></div>
            <p>Yêu cầu thanh toán từ <strong>Atlas Store</strong></p>
            <p>Tài khoản ví: <?= e($order->shipPhone) ?></p>
        </div>
    <?php endif; ?>

    <?php if ($failedCount > 0): ?>
        <p class="shop-text-error">Đã có <?= $failedCount ?> lần thanh toán thất bại.</p>
    <?php endif; ?>

    <form action="<?= e(url('/payment/' . $order->orderCode . '/simulate')) ?>" method="POST" class="shop-payment__actions">
        <?= Csrf::field() ?>
        <button type="submit" name="outcome" value="success" class="shop-btn shop-btn--primary">
            <?= $isQr ? 'Mô phỏng chuyển khoản thành công' : 'Chấp nhận thanh toán' ?>
        </button>
        <button type="submit" name="outcome" value="failed" class="shop-btn shop-btn--danger">
            <?= $isQr ? 'Mô phỏng thất bại' : 'Từ chối' ?>
        </button>
    </form>
    <p><a href="<?= e(url('/account/orders/' . $order->orderCode)) ?>" class="shop-link">Thanh toán sau — xem đơn hàng</a></p>
</div>
