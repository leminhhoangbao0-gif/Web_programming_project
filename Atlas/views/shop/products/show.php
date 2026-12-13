<?php
$image=$product->image_url ?: 'https://images.unsplash.com/photo-1598554747436-c9293d6a588f?auto=format&fit=crop&w=1000&q=85';
?>
<section class="page-intro product-page-intro"><p class="eyebrow"><?= e(strtoupper((string)($product->category_name??'ATLAS COLLECTION'))) ?></p><h1><?= e($product->name) ?></h1><p>Thiết kế tinh giản cho phong cách mỗi ngày.</p></section>
<div class="product-detail atlas-product-detail">
  <div class="product-detail__visual"><img src="<?= e($image) ?>" alt="<?= e($product->name) ?>"></div>
  <div class="product-detail__info">
    <p class="eyebrow">ATLAS / EVERYDAY COLLECTION</p>
    <h2><?= e($product->name) ?></h2>
    <div class="detail-price"><?= money($product->sale_price ?: $product->price) ?></div>
    <p><?= nl2br(e($product->description??'Sản phẩm được tuyển chọn bởi Atlas với thiết kế dễ ứng dụng.')) ?></p>
    <p class="stock-note"><?= (int)$product->stock_quantity>0?'Còn '.(int)$product->stock_quantity.' sản phẩm':'Tạm hết hàng' ?></p>
    <?php if((int)$product->stock_quantity>0): ?>
      <form method="post" action="<?= e(url('/cart/add')) ?>" class="atlas-add-form">
        <?= \Atlas\Core\Csrf::field() ?><input type="hidden" name="product_id" value="<?= (int)$product->id ?>">
        <label>SỐ LƯỢNG<input type="number" name="quantity" value="1" min="1" max="<?= min(99,(int)$product->stock_quantity) ?>"></label>
        <button class="dark-btn full-btn">THÊM VÀO GIỎ HÀNG ↗</button>
      </form>
    <?php endif; ?>
    <div class="product-promises"><span>✓ Sản phẩm chính hãng</span><span>✓ Hỗ trợ đổi trả</span><span>✓ Thanh toán COD</span></div>
  </div>
</div>
