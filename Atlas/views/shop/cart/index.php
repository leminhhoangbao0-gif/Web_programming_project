<section class="page-intro"><p class="eyebrow">YOUR ATLAS SELECTION</p><h1>Giỏ hàng</h1><p>Kiểm tra lựa chọn của bạn trước khi thanh toán.</p></section>
<?php if(empty($items)): ?>
  <div class="empty-state"><h3>Giỏ hàng đang trống</h3><p>Hãy chọn vài sản phẩm bạn yêu thích.</p><a class="dark-btn" href="<?= e(url('/products')) ?>">TIẾP TỤC MUA SẮM ↗</a></div>
<?php else: ?>
  <form method="post" action="<?= e(url('/cart/update')) ?>" class="atlas-cart-form">
    <?= \Atlas\Core\Csrf::field() ?>
    <div class="atlas-cart-list">
      <?php foreach($items as $item): $p=$item['product']; $img=$p->image_url ?: 'https://images.unsplash.com/photo-1598554747436-c9293d6a588f?auto=format&fit=crop&w=300&q=80'; ?>
        <div class="atlas-cart-row">
          <img src="<?= e($img) ?>" alt="<?= e($p->name) ?>">
          <div class="atlas-cart-info"><span class="eyebrow">ATLAS COLLECTION</span><h3><?= e($p->name) ?></h3><p><?= money($item['price']) ?></p></div>
          <label class="qty-label">SỐ LƯỢNG<input type="number" min="0" max="99" name="quantities[<?= (int)$p->id ?>]" value="<?= (int)$item['quantity'] ?>"></label>
          <strong><?= money($item['line_total']) ?></strong>
          <button class="remove-link" type="submit" formaction="<?= e(url('/cart/remove/'.$p->id)) ?>" formmethod="post">Xóa</button>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="cart-summary">
      <button class="plain-btn update-cart-btn">CẬP NHẬT GIỎ HÀNG</button>
      <div><span>Tạm tính</span><strong><?= money($total) ?></strong><a class="dark-btn" href="<?= e(url('/checkout')) ?>">TIẾN HÀNH THANH TOÁN ↗</a></div>
    </div>
  </form>
<?php endif; ?>
