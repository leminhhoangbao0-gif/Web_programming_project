<?php
$categoryImages = [
 ['name'=>'Áo / TOPS','slug'=>'ao','image'=>'https://images.unsplash.com/photo-1551163943-3f6a855d1153?auto=format&fit=crop&w=700&q=80'],
 ['name'=>'Quần / BOTTOMS','slug'=>'quan','image'=>'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?auto=format&fit=crop&w=700&q=80'],
 ['name'=>'Váy / DRESSES','slug'=>'vay','image'=>'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=700&q=80'],
 ['name'=>'Phụ kiện','slug'=>'phu-kien','image'=>'https://images.unsplash.com/photo-1611652022419-a9419f74343d?auto=format&fit=crop&w=700&q=80'],
];
$fallbacks = [
 'Áo'=>'https://images.unsplash.com/photo-1598554747436-c9293d6a588f?auto=format&fit=crop&w=800&q=85',
 'Quần'=>'https://images.unsplash.com/photo-1509551388413-e18d0ac5d495?auto=format&fit=crop&w=800&q=85',
 'Váy'=>'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=800&q=85',
 'Phụ kiện'=>'https://images.unsplash.com/photo-1584917865442-de89df76afd3?auto=format&fit=crop&w=800&q=85',
];
?>
<section class="hero atlas-hero">
  <div class="hero-copy">
    <p class="eyebrow">ATLAS COLLECTION / 2026</p>
    <h1>Phong cách<br><em>là chính bạn.</em></h1>
    <p class="hero-desc">Những lựa chọn tinh giản, tinh tế và dễ ứng dụng — dành cho nhịp sống hiện đại.</p>
    <a class="dark-btn" href="<?= e(url('/products')) ?>">KHÁM PHÁ BỘ SƯU TẬP <span>↗</span></a>
    <div class="hero-note"><span>01 — 06</span><i></i> EVERYDAY ESSENTIALS</div>
  </div>
  <div class="hero-image">
    <img src="https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=1200&q=85" alt="Atlas fashion collection" onerror="this.src='https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=1200&q=85'">
    <div class="image-label">EFFORTLESS<br><b>ELEGANCE</b></div>
  </div>
</section>
<section class="benefits">
  <div><span>✧</span><b>Chất liệu chọn lọc</b><small>Ưu tiên sự thoải mái và bền đẹp</small></div>
  <div><span>♡</span><b>Hỗ trợ tận tâm</b><small>Đồng hành trong từng đơn hàng</small></div>
  <div><span>♧</span><b>Giao hàng toàn quốc</b><small>Đặt hàng nhanh chóng, tiện lợi</small></div>
</section>
<section class="section-block">
  <div class="section-heading"><div><p class="eyebrow">CURATED FOR YOU</p><h2>Danh mục <em>nổi bật</em></h2></div><a href="<?= e(url('/products')) ?>" class="text-link">Xem tất cả ↗</a></div>
  <div class="category-grid">
    <?php foreach($categoryImages as $cat): ?>
      <a class="category-card" href="<?= e(url('/category/'.$cat['slug'])) ?>">
        <img src="<?= e($cat['image']) ?>" alt="<?= e($cat['name']) ?>" loading="lazy"><span><?= e(strtoupper($cat['name'])) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<section class="section-block product-section">
  <div class="section-heading"><div><p class="eyebrow">MOST LOVED</p><h2>Sản phẩm <em>nổi bật</em></h2></div><a href="<?= e(url('/products')) ?>" class="text-link">Khám phá shop ↗</a></div>
  <?php if(empty($products)): ?>
    <div class="empty-state"><h3>Bộ sưu tập đang được chuẩn bị</h3><p>Sản phẩm sẽ xuất hiện tại đây sau khi quản trị viên thêm dữ liệu.</p></div>
  <?php else: ?>
    <div class="product-grid">
      <?php foreach($products as $p): $image=$p->image_url ?: ($fallbacks[$p->category_name??'']??$fallbacks['Áo']); ?>
        <article class="product-card">
          <a class="product-image" href="<?= e(url('/products/'.$p->slug)) ?>">
            <img src="<?= e($image) ?>" alt="<?= e($p->name) ?>" loading="lazy">
            <?php if(!empty($p->is_featured)): ?><span class="product-tag">ATLAS PICK</span><?php endif; ?>
            <span class="quick-add">XEM CHI TIẾT ↗</span>
          </a>
          <div class="product-info"><span class="product-category"><?= e(strtoupper((string)($p->category_name??'ATLAS'))) ?></span><div class="product-name"><a href="<?= e(url('/products/'.$p->slug)) ?>"><?= e($p->name) ?></a></div><div class="product-price"><?= money($p->sale_price ?: $p->price) ?></div></div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<section class="quote-banner"><p class="eyebrow">ATLAS EVERYDAY</p><h2>Wear what makes<br>you <em>feel like you.</em></h2><a href="<?= e(url('/products')) ?>" class="light-link">TÌM PHONG CÁCH CỦA BẠN ↗</a></section>
