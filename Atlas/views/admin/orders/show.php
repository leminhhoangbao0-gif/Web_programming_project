<?php use Atlas\Models\OrderStatus; ?>
<div class="page-head">
    <h1>Order <?= e($order->orderCode) ?> <span class="<?= OrderStatus::badgeClass($order->status) ?>"><?= OrderStatus::label($order->status) ?></span></h1>
    <a class="btn" href="<?= url('/admin/orders') ?>">← Back</a>
</div>

<?php if ($next): ?>
<form class="card inline-form" method="post" action="<?= url("/admin/orders/{$order->id}/status") ?>">
    <?= csrf_field() ?>
    <strong>Move to:</strong>
    <input name="note" placeholder="Note (optional)" maxlength="255">
    <?php foreach ($next as $to): ?>
        <button class="btn <?= $to === 'cancelled' ? 'btn-danger' : 'btn-primary' ?>" name="to" value="<?= $to ?>"
            <?= $to === 'cancelled' ? 'data-confirm-click="Cancel this order?"' : '' ?>><?= OrderStatus::label($to) ?></button>
    <?php endforeach; ?>
</form>
<?php endif; ?>

<div class="grid-2">
    <div class="card">
        <h3>Customer & shipping</h3>
        <p><?= e($order->customerName) ?> (<?= e($order->customerEmail) ?>)</p>
        <p><strong><?= e($order->shipName) ?></strong> · <?= e($order->shipPhone) ?><br><?= e($order->shipAddress) ?></p>
        <p>Delivery: <?= e($order->deliveryOption) ?></p>
        <?php if ($order->customerNote): ?><p class="muted">Note: <?= e($order->customerNote) ?></p><?php endif; ?>
    </div>
    <div class="card">
        <h3>Payment</h3>
        <p>Method: <strong><?= e($order->paymentMethod) ?></strong> · Status: <strong><?= e($order->paymentStatus) ?></strong></p>
        <p>Stock deducted: <?= $order->stockDeducted ? 'yes' : 'no' ?></p>
        <table class="table small">
            <thead><tr><th>#</th><th>Amount</th><th>Status</th><th>Ref</th><th>Time</th></tr></thead>
            <?php foreach ($payments as $pm): ?>
                <tr><td><?= $pm->id ?></td><td><?= money($pm->amount) ?></td><td><?= e($pm->status) ?></td><td><?= e($pm->transactionRef) ?></td><td><?= e($pm->createdAt) ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<h3>Items</h3>
<table class="table">
    <thead><tr><th>Product</th><th>Unit price</th><th>Qty</th><th>Total</th></tr></thead>
    <?php foreach ($order->items as $i): ?>
        <tr><td><?= e($i->productName) ?></td><td><?= money($i->unitPrice) ?></td><td><?= $i->quantity ?></td><td><?= money($i->lineTotal) ?></td></tr>
    <?php endforeach; ?>
    <tfoot>
        <tr><td colspan="3">Subtotal</td><td><?= money($order->subtotal) ?></td></tr>
        <tr><td colspan="3">Shipping</td><td><?= money($order->shippingFee) ?></td></tr>
        <tr><td colspan="3">Discount</td><td><?= money($order->discountAmount) ?></td></tr>
        <tr><td colspan="3">Tax</td><td><?= money($order->taxAmount) ?></td></tr>
        <tr><td colspan="3"><strong>Total</strong></td><td><strong><?= money($order->total) ?></strong></td></tr>
    </tfoot>
</table>

<h3>Status history</h3>
<table class="table small">
    <thead><tr><th>Time</th><th>From</th><th>To</th><th>Note</th></tr></thead>
    <?php foreach ($history as $h): ?>
        <tr><td><?= e($h['created_at']) ?></td><td><?= e($h['from_status'] ?? '—') ?></td><td><?= e($h['to_status']) ?></td><td><?= e($h['note']) ?></td></tr>
    <?php endforeach; ?>
</table>
