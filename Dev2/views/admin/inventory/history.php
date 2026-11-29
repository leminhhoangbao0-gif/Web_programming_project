<div class="page-head">
    <h1>Stock history – <?= e($product->name) ?></h1>
    <a class="btn" href="<?= url('/admin/inventory') ?>">← Back</a>
</div>
<p>Current stock: <strong><?= $product->stockQuantity ?></strong></p>
<table class="table">
    <thead><tr><th>Time</th><th>Change</th><th>Reason</th><th>Order</th><th>By</th><th>Note</th></tr></thead>
    <?php foreach ($movements as $m): ?>
        <tr>
            <td><?= e($m['created_at']) ?></td>
            <td class="<?= $m['change_qty'] < 0 ? 'neg' : 'pos' ?>"><?= $m['change_qty'] > 0 ? '+' : '' ?><?= (int)$m['change_qty'] ?></td>
            <td><?= e($m['reason']) ?></td>
            <td><?= e($m['order_code'] ?? '') ?></td>
            <td><?= e($m['admin_name'] ?? '') ?></td>
            <td><?= e($m['note'] ?? '') ?></td>
        </tr>
    <?php endforeach; ?>
</table>
