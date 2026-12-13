<?php
declare(strict_types=1);
use Atlas\Models\OrderStatus;

$methodLabels = ['cod' => 'Thanh toán khi nhận hàng (COD)', 'bank_qr' => 'Chuyển khoản / QR', 'mock_ewallet' => 'Ví điện tử (mô phỏng)'];
$paymentLabels = ['unpaid' => 'Chưa thanh toán', 'paid' => 'Đã thanh toán', 'failed' => 'Thanh toán lỗi', 'refunded' => 'Đã hoàn tiền'];
?>
<div class="shop-payment shop-card shop-success">
    <div class="shop-success__icon">✓</div>
    <h1>Cảm ơn bạn đã đặt hàng!</h1>
    <p>Mã đơn hàng: <strong><?= e($order->orderCode) ?></strong></p>
    <p>Tổng tiền: <strong><?= money($order->total) ?></strong> — <?= e($methodLabels[$order->paymentMethod] ?? $order->paymentMethod) ?></p>
    <p>Trạng thái thanh toán: <strong><?= e($paymentLabels[$order->paymentStatus] ?? $order->paymentStatus) ?></strong></p>
    <p class="shop-muted">Đơn hàng đang ở trạng thái "<?= e(OrderStatus::label($order->status)) ?>". Cửa hàng sẽ xác nhận đơn trong thời gian sớm nhất.</p>
    <div class="shop-payment__actions">
        <a href="<?= e(url('/account/orders/' . $order->orderCode)) ?>" class="shop-btn shop-btn--primary">Theo dõi đơn hàng</a>
        <a href="<?= e(url('/products')) ?>" class="shop-btn shop-btn--outline">Tiếp tục mua sắm</a>
    </div>
</div>
