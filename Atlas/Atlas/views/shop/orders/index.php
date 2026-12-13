<?php
declare(strict_types=1);
use Atlas\Models\OrderStatus;
?>
<div class="shop-account-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <section class="shop-account-content">
        <div class="shop-card">
            <h2>Đơn hàng của tôi</h2>
            <?php if (empty($orders)): ?>
                <p class="shop-muted">Bạn chưa có đơn hàng nào. <a href="<?= e(url('/products')) ?>" class="shop-link">Mua sắm ngay</a></p>
            <?php else: ?>
                <div class="shop-table-wrap">
                <table class="shop-table">
                    <thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th class="shop-right">Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><strong><?= e($o->orderCode) ?></strong></td>
                            <td><?= e(date('d/m/Y H:i', strtotime($o->createdAt))) ?></td>
                            <td class="shop-right"><?= money($o->total) ?></td>
                            <td><span class="<?= e(OrderStatus::badgeClass($o->status)) ?>"><?= e(OrderStatus::label($o->status)) ?></span></td>
                            <td><a href="<?= e(url('/account/orders/' . $o->orderCode)) ?>" class="shop-link">Chi tiết</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php $paginationPath = '/account/orders'; $paginationQuery = []; require __DIR__ . '/../../partials/pagination.php'; ?>
            <?php endif; ?>
        </div>
    </section>
</div>
