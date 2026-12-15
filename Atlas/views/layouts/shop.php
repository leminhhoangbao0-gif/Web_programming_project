<?php
declare(strict_types=1);
use Atlas\Core\Csrf;
use Atlas\Core\Session;
use Atlas\Repositories\CategoryRepository;
use Atlas\Services\AuthService;

$currentUser = null;
$isLoggedIn = false;
$isAdmin = false;

if (Session::get('user_id')) {
    try {
        $auth = new AuthService();
        $currentUser = $auth->currentUser();
        $isLoggedIn = $auth->check('customer');
        $isAdmin = $auth->check('admin');
    } catch (\Throwable $e) {
        $currentUser = null;
        $isLoggedIn = false;
        $isAdmin = false;
    }
}
$pageTitle = isset($title) && is_string($title) && $title !== '' ? $title . ' - Atlas' : 'Atlas — Modern Store';
$categories = [];
try { $categories = (new CategoryRepository())->tree(true); } catch (\Throwable $e) {}
$cartCount = array_sum((array) Session::get('cart', []));
$searchQuery = isset($_GET['q']) && is_string($_GET['q']) ? $_GET['q'] : '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#f7f4ef">
  <meta name="csrf-token" content="<?= e(\Atlas\Core\Csrf::token()) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('/assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('/assets/css/atlas-fashion.css')) ?>">
  <?php if (isset($extraCss) && is_array($extraCss)): foreach ($extraCss as $cssPath): ?>
    <link rel="stylesheet" href="<?= e(url((string)$cssPath)) ?>">
  <?php endforeach; endif; ?>
</head>
<body>
  <div class="announcement">FREESHIP CHO ĐƠN HÀNG TỪ 799K <span>✦</span> ATLAS — MODERN ESSENTIALS</div>
  <header class="site-header">
    <button class="icon-btn mobile-menu" id="menuToggle" aria-label="Mở menu">☰</button>
    <a class="brand" href="<?= e(url('/')) ?>">ATLAS<span>.</span><small>MODERN ESSENTIALS</small></a>
    <nav class="main-nav" id="mainNav">
      <a href="<?= e(url('/')) ?>" class="<?= ($title??'')==='Trang chủ'?'active':'' ?>">Trang chủ</a>
      <a href="<?= e(url('/products')) ?>">Sản phẩm</a>
      <?php foreach (array_slice($categories,0,3) as $cat): ?>
        <a href="<?= e(url('/category/'.$cat->slug)) ?>"><?= e($cat->name) ?></a>
      <?php endforeach; ?>
      <a href="<?= e(url('/about')) ?>">Về Atlas</a>
    </nav>
    <div class="header-actions">
      <button class="icon-btn" id="searchToggle" aria-label="Tìm kiếm">⌕</button>
      <?php if ($isAdmin): ?>
    <a class="dark-btn" href="<?= e(url('/admin/dashboard')) ?>">Quản trị</a>
      <?php endif; ?>
      <?php if ($isLoggedIn && $currentUser): ?>
        <div class="atlas-account-menu">
          <a class="icon-btn" href="<?= e(url('/account/profile')) ?>" aria-label="Tài khoản">♙</a>
          <div class="atlas-account-dropdown">
            <a href="<?= e(url('/account/profile')) ?>">Hồ sơ cá nhân</a>
            <a href="<?= e(url('/account/addresses')) ?>">Sổ địa chỉ</a>
            <a href="<?= e(url('/account/orders')) ?>">Đơn hàng của tôi</a>
            <a href="<?= e(url('/account/password')) ?>">Đổi mật khẩu</a>
            <form action="<?= e(url('/logout')) ?>" method="post"><?= \Atlas\Core\Csrf::field() ?><button type="submit">Đăng xuất</button></form>
          </div>
        </div>
        <?php elseif (!$isAdmin): ?>
      <a class="icon-btn" href="<?= e(url('/login')) ?>" aria-label="Đăng nhập">♙</a>
        <?php endif; ?>
      <a class="icon-btn bag-button" href="<?= e(url('/cart')) ?>" aria-label="Giỏ hàng">♧<span class="cart-count"><?= (int)$cartCount ?></span></a>
    </div>
  </header>
  <form class="search-panel hidden" id="searchPanel" action="<?= e(url('/products')) ?>" method="get">
    <input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="Tìm sản phẩm bạn yêu thích...">
    <button class="dark-btn" type="submit">TÌM KIẾM</button>
  </form>
  <main class="atlas-main">
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <?= $content ?? '' ?>
  </main>
  <footer class="footer">
    <div class="footer-top">
      <div><a class="brand footer-brand" href="<?= e(url('/')) ?>">ATLAS<span>.</span></a><p>Modern essentials for<br>your everyday story.</p></div>
      <div><b>KHÁM PHÁ</b><a href="<?= e(url('/products')) ?>">Sản phẩm</a><a href="<?= e(url('/about')) ?>">Về Atlas</a><a href="<?= e(url('/account/profile')) ?>">Tài khoản</a></div>
      <div><b>HỖ TRỢ</b><a href="<?= e(url('/account/orders')) ?>">Đơn hàng của tôi</a><a href="<?= e(url('/cart')) ?>">Giỏ hàng</a><a href="mailto:hello@atlas.example">Liên hệ: hello@atlas.example</a></div>
      <div class="newsletter"><b>NHẬN TIN TỪ ATLAS</b><p>Cập nhật bộ sưu tập và ưu đãi mới.</p><form action="<?= e(url('/newsletter')) ?>" method="post"><?= \Atlas\Core\Csrf::field() ?><input type="email" name="email" placeholder="Email của bạn" required><button aria-label="Đăng ký">→</button></form></div>
    </div>
    <div class="footer-bottom"><span>© <?= date('Y') ?> ATLAS. TEAM 06.</span><span>MODERN ESSENTIALS · EVERYDAY STYLE</span></div>
  </footer>
  <script>
    document.getElementById('menuToggle')?.addEventListener('click',()=>document.getElementById('mainNav')?.classList.toggle('open'));\n    document.getElementById('searchToggle')?.addEventListener('click',()=>document.getElementById('searchPanel')?.classList.toggle('hidden'));
  </script>
  <script src="<?= e(url('/assets/js/atlas-cart.js')) ?>"></script>
  <?php if (isset($extraJs) && is_array($extraJs)): foreach ($extraJs as $jsPath): ?>
    <script src="<?= e(url((string)$jsPath)) ?>"></script>
  <?php endforeach; endif; ?>
</body>
</html>
