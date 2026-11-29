<?php use Atlas\Models\OrderStatus; ?>
<h1>Orders</h1>
<form class="card filter-bar" method="get">
    <input name="code" placeholder="Order code" value="<?= e($filters['code'] ?? '') ?>">
    <input name="q" placeholder="Customer name / email" value="<?= e($filters['q'] ?? '') ?>">
    <select name="status"><option value="">All statuses</option>
        <?php foreach (OrderStatus::all() as $s): ?><option value="<?= $s ?>" <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= OrderStatus::label($s) ?></option><?php endforeach; ?>
    </select>
    <label>From <input type="date" name="date_from" value="<?= e($filters['date_from'] ?? '') ?>"></label>
    <label>To <input type="date" name="date_to" value="<?= e($filters['date_to'] ?? '') ?>"></label>
    <button class="btn">Filter</button>
</form>
<table class="table">
    <thead><tr><th>Code</th><th>Date</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
        <tr>
            <td><?= e($o->orderCode) ?></td>
            <td><?= e(date('d/m/Y H:i', strtotime($o->createdAt))) ?></td>
            <td><?= e($o->customerName) ?><br><small class="muted"><?= e($o->customerEmail) ?></small></td>
            <td><?= money($o->total) ?></td>
            <td><?= e($o->paymentMethod) ?> · <?= e($o->paymentStatus) ?></td>
            <td><span class="<?= OrderStatus::badgeClass($o->status) ?>"><?= OrderStatus::label($o->status) ?></span></td>
            <td><a class="btn" href="<?= url("/admin/orders/{$o->id}") ?>">Open</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$orders): ?><tr><td colspan="7" class="muted">No orders found.</td></tr><?php endif; ?>
    </tbody>
</table>
<?= $paginator->render('/admin/orders', $filters) ?>
