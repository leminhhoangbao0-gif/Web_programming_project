<section class="page-intro"><p class="eyebrow">ALMOST YOURS</p><h1>Thông tin <em>đặt hàng</em></h1><p>Vui lòng kiểm tra thông tin nhận hàng của bạn.</p></section>
<div class="checkout-grid atlas-checkout">
  <form method="post" action="<?= e(url('/checkout')) ?>" class="checkout-form">
    <?= \Atlas\Core\Csrf::field() ?>
    <div class="checkout-fields">
      <label>Họ và tên<input name="ship_name" required value="<?= e(old('ship_name',$user->fullName??'')) ?>" placeholder="Nguyễn Văn A"></label>
      <label>Số điện thoại<input name="ship_phone" required value="<?= e(old('ship_phone',$user->phone??'')) ?>" placeholder="09xxxxxxxx"></label>
      <label>Địa chỉ giao hàng<textarea name="ship_address" required rows="3" placeholder="Số nhà, đường, phường, quận..."><?= e(old('ship_address')) ?></textarea></label>
      <label>Ghi chú<textarea name="customer_note" rows="2" placeholder="Ghi chú cho cửa hàng"><?= e(old('customer_note')) ?></textarea></label>
    </div>
    <aside class="order-summary"><h3>Đơn hàng của bạn</h3>
      <?php foreach($items as $it): ?><div class="summary-line"><span><?= e($it['product_name']) ?> × <?= (int)$it['quantity'] ?></span><b><?= money($it['line_total']) ?></b></div><?php endforeach; ?>
      <div class="subtotal"><span>Tổng thanh toán</span><b><?= money($total) ?></b></div>
      <div class="payment-note"><strong>Thanh toán khi nhận hàng (COD)</strong><p>Bạn thanh toán trực tiếp khi nhận được sản phẩm.</p></div>
      <button class="dark-btn full-btn">XÁC NHẬN ĐẶT HÀNG ↗</button>
    </aside>
  </form>
</div>
