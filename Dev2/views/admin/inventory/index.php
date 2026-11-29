<h1>Inventory</h1>
<form class="card filter-bar" method="get">
    <input name="q" placeholder="Product name" value="<?= e($filters['q'] ?? '') ?>">
    <select name="stock"><option value="">Any stock</option>
        <?php foreach (['in' => 'In stock', 'low' => 'Low (≤5)', 'out' => 'Out of stock'] as $k => $l): ?><option value="<?= $k ?>" <?= ($filters['stock'] ?? '') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select>
    <button class="btn">Filter</button>
</form>
<table class="table">
    <thead><tr><th>Product</th><th>Stock</th><th>Adjust (+ / −)</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): ?>
        <tr class="<?= $p->stockQuantity === 0 ? 'row-out' : ($p->stockQuantity <= 5 ? 'row-low' : '') ?>">
            <td><?= e($p->name) ?></td>
            <td><strong><?= $p->stockQuantity ?></strong></td>
            <td>
                <form class="inline-form" method="post" action="<?= url("/admin/inventory/{$p->id}/adjust") ?>">
                    <?= csrf_field() ?>
                    <input type="number" name="delta" placeholder="e.g. 10 or -2" class="w-120" required>
                    <input name="note" placeholder="Reason" maxlength="255">
                    <button class="btn btn-primary">Apply</button>
                </form>
            </td>
            <td><a href="<?= url("/admin/inventory/{$p->id}/history") ?>">History</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?= $paginator->render('/admin/inventory', $filters) ?>
