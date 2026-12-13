<?php
$fallbacks = [
 'Áo'=>'https://images.unsplash.com/photo-1598554747436-c9293d6a588f?auto=format&fit=crop&w=800&q=85',
 'Quần'=>'https://images.unsplash.com/photo-1509551388413-e18d0ac5d495?auto=format&fit=crop&w=800&q=85',
 'Váy'=>'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=800&q=85',
 'Phụ kiện'=>'https://images.unsplash.com/photo-1584917865442-de89df76afd3?auto=format&fit=crop&w=800&q=85',
];
?>
<section class="page-intro"><p class="eyebrow">THE ATLAS EDIT</p><h1><?= e($title??'Our collection') ?></h1><p>Những món đồ bạn sẽ muốn sử dụng mỗi ngày.</p></section>
<div class="shop-toolbar">
  <form class="atlas-search" action="<?= e(url('/products')) ?>" method="get">
    <input type="search" name="q" value="<?= e($filters['q']??'') ?>" placeholder="Tìm sản phẩm bạn yêu thích...">
    <?php if(!empty($filters['category_id'])): ?><input type="hidden" name="category_id" value="<?= (int)$filters['category_id'] ?>"><?php endif; ?>
    <button class="dark-btn">TÌM KIẾM</button>
    <select name="sort" aria-label="Sắp xếp" onchange="this.form.submit()">
      <option value="featured" <?= ($filters['sort']??'featured')==='featured'?'selected':'' ?>>Nổi bật</option>
      <option value="low" <?= ($filters['sort']??'')==='low'?'selected':'' ?>>Giá tăng dần</option>
      <option value="high" <?= ($filters['sort']??'')==='high'?'selected':'' ?>>Giá giảm dần</option>
      <option value="new" <?= ($filters['sort']??'')==='new'?'selected':'' ?>>Mới nhất</option>
    </select>
  </form>
  <div class="filter-row">
    <a class="filter-chip <?= empty($filters['category_id'])?'active':'' ?>" href="<?= e(url('/products')) ?>">Tất cả</a>
    <?php foreach(($categories??[]) as $cat): ?><a class="filter-chip <?= (int)($filters['category_id']??0)===(int)$cat->id?'active':'' ?>" href="<?= e(url('/category/'.$cat->slug)) ?>"><?= e($cat->name) ?></a><?php endforeach; ?>
  </div>
</div>
<?php if(!empty($dbError)): ?>
  <div class="empty-state"><h3>Chưa kết nối cơ sở dữ liệu</h3><p>Hãy bật MySQL, import migration và seed trong thư mục database để tải danh sách sản phẩm.</p></div>
<?php elseif(empty($products)): ?>
  <div class="empty-state"><h3>Chưa tìm thấy sản phẩm phù hợp</h3><p>Thử từ khóa khác hoặc quay lại sau nhé.</p></div>
<?php else: ?>
  <div class="product-grid shop-grid">
    <?php foreach($products as $p): $image=$p->image_url ?: ($fallbacks[$p->category_name??'']??$fallbacks['Áo']); ?>
      <article class="product-card">
        <a class="product-image" href="<?= e(url('/products/'.$p->slug)) ?>"><img src="<?= e($image) ?>" alt="<?= e($p->name) ?>" loading="lazy"><span class="quick-add">XEM CHI TIẾT ↗</span></a>
        <div class="product-info"><span class="product-category"><?= e(strtoupper((string)($p->category_name??'ATLAS'))) ?></span><div class="product-name"><a href="<?= e(url('/products/'.$p->slug)) ?>"><?= e($p->name) ?></a></div><div class="product-price"><?= money($p->sale_price ?: $p->price) ?></div></div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php if(isset($paginator) && $paginator->pages()>1): ?><nav class="pagination"><?php for($i=1;$i<=$paginator->pages();$i++): ?><a class="<?= $i===$paginator->page?'active':'' ?>" href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>"><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
<?php endif; ?>
