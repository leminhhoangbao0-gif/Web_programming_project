<?php
declare(strict_types=1);
use Atlas\Core\Csrf;
use Atlas\Models\OrderStatus;

$steps = [OrderStatus::PENDING, OrderStatus::CONFIRMED, OrderStatus::SHIPPING, OrderStatus::DELIVERED];
$reached = [];
foreach ($history as $h) {
    $reached[$h['to_status']] = $h['created_at'];
}
$currentIndex = array_search($order->status, $steps, true);
$fmt = static fn(?string $v): string => $v ? date('d/m/Y H:i', strtotime($v)) : '';
$methodLabels = ['cod' => 'Thanh toán khi nhận hàng (COD)', 'bank_qr' => 'Chuyển khoản / QR', 'mock_ewallet' => 'Ví điện tử (mô phỏng)'];
$paymentLabels = ['unpaid' => 'Chưa thanh toán', 'paid' => 'Đã thanh toán', 'failed' => 'Thanh toán lỗi', 'refunded' => 'Đã hoàn tiền'];
?>
<div class="shop-account-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <section class="shop-account-content">
        <p><a href="<?= e(url('/account/orders')) ?>" class="shop-link">← Đơn hàng của tôi</a></p>

        <div class="shop-card">
            <div class="shop-order-head">
                <div>
                    <h2>Đơn hàng <?= e($order->orderCode) ?></h2>
                    <span class="shop-muted">Đặt lúc <?= e($fmt($order->createdAt)) ?></span>
                </div>
                <span class="<?= e(OrderStatus::badgeClass($order->status)) ?>"><?= e(OrderStatus::label($order->status)) ?></span>
            </div>

            <?php if ($order->status === OrderStatus::CANCELLED): ?>
                <div class="shop-tracker-cancelled">Đơn hàng đã bị hủy lúc <?= e($fmt($order->cancelledAt)) ?>.</div>
            <?php else: ?>
                <ol class="shop-tracker">
                    <?php foreach ($steps as $i => $step): ?>
                        <li class="<?= $currentIndex !== false && $i <= $currentIndex ? 'is-done' : '' ?> <?= $i === $currentIndex ? 'is-current' : '' ?>">
                            <span class="shop-tracker__dot"><?= $i + 1 ?></span>
                            <strong><?= e(OrderStatus::label($step)) ?></strong>
                            <small><?= isset($reached[$step]) ? e($fmt($reached[$step])) : '' ?></small>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>

            <?php if ($order->status === OrderStatus::PENDING): ?>
                <div class="shop-order-actions">
                    <?php if ($order->paymentMethod !== 'cod' && $order->paymentStatus !== 'paid'): ?>
                        <a href="<?= e(url('/payment/' . $order->orderCode)) ?>" class="shop-btn shop-btn--primary">Thanh toán ngay</a>
                    <?php endif; ?>
                    <form action="<?= e(url('/account/orders/' . $order->orderCode . '/cancel')) ?>" method="POST" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?');">
                        <?= Csrf::field() ?>
                        <button type="submit" class="shop-btn shop-btn--danger">Hủy đơn hàng</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <div class="shop-card">
            <h3>Hóa đơn</h3>
            <div class="shop-table-wrap">
            <table class="shop-table">
                <thead><tr><th>Sản phẩm</th><th class="shop-right">Đơn giá</th><th class="shop-right">SL</th><th class="shop-right">Thành tiền</th></tr></thead>
                <tbody>
                <?php foreach ($order->items as $item): ?>
                    <tr>
                        <td>
                            <?php $slug = $slugs[$item->productId] ?? null; ?>
                            <?php if ($slug): ?>
                                <a href="<?= e(url('/product/' . $slug)) ?>" class="shop-link"><?= e($item->productName) ?></a>
                            <?php else: ?>
                                <?= e($item->productName) ?>
                            <?php endif; ?>
                            <?php if ($order->status === OrderStatus::DELIVERED && $slug): ?>
                                <br><a href="<?= e(url('/product/' . $slug)) ?>#reviews" class="shop-muted">Viết đánh giá</a>
                            <?php endif; ?>
                        </td>
                        <td class="shop-right"><?= money($item->unitPrice) ?></td>
                        <td class="shop-right"><?= $item->quantity ?></td>
                        <td class="shop-right"><?= money($item->lineTotal) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><td colspan="3" class="shop-right">Tạm tính</td><td class="shop-right"><?= money($order->subtotal) ?></td></tr>
                    <tr><td colspan="3" class="shop-right">Phí vận chuyển</td><td class="shop-right"><?= money($order->shippingFee) ?></td></tr>
                    <?php if ($order->discountAmount > 0): ?>
                        <tr><td colspan="3" class="shop-right">Giảm giá</td><td class="shop-right">−<?= money($order->discountAmount) ?></td></tr>
                    <?php endif; ?>
                    <tr class="shop-total-row"><td colspan="3" class="shop-right">Tổng cộng</td><td class="shop-right"><?= money($order->total) ?></td></tr>
                </tfoot>
            </table>
            </div>
        </div>

        <div class="shop-address-grid">
            <div class="shop-card">
                <h3>Giao hàng</h3>
                <p><strong><?= e($order->shipName) ?></strong> — <?= e($order->shipPhone) ?></p>
                <p><?= e($order->shipAddress) ?></p>
                <?php if ($order->customerNote): ?><p class="shop-muted">Ghi chú: <?= e($order->customerNote) ?></p><?php endif; ?>
            </div>
            <div class="shop-card">
                <h3>Thanh toán</h3>
                <p><?= e($methodLabels[$order->paymentMethod] ?? $order->paymentMethod) ?></p>
                <p>Trạng thái: <strong><?= e($paymentLabels[$order->paymentStatus] ?? $order->paymentStatus) ?></strong></p>
                <?php if ($payment && $payment->transactionRef): ?><p class="shop-muted">Mã giao dịch: <?= e($payment->transactionRef) ?></p><?php endif; ?>
            </div>
        </div>
    </section>
</div>
