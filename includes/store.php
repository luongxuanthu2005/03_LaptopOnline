<?php
require_once __DIR__ . '/auth.php';

function store_image(?string $filename, ?string $category = null): string
{
    $name = $filename ? basename($filename) : '';
    $path = __DIR__ . '/../assets/images/' . $name;
    if ($name !== '' && is_file($path)) {
        return 'assets/images/' . rawurlencode($name);
    }

    $categoryImages = [
        'GAMIN' => 'licensed-laptop-gaming.jpg',
        'VANPH' => 'licensed-laptop-desk.jpg',
        'DOHOA' => 'licensed-laptop-headphones.jpg',
        'MONGN' => 'licensed-laptop-general.jpg',
        'SINHV' => 'licensed-laptop-typing.jpg',
    ];
    $fallback = $categoryImages[$category ?? ''] ?? 'laptop-placeholder.svg';
    if (is_file(__DIR__ . '/../assets/images/' . $fallback)) {
        return 'assets/images/' . rawurlencode($fallback);
    }
    return 'assets/images/laptop-placeholder.svg';
}

function store_category_url(string $category): string
{
    $pages = [
        'GAMIN' => 'laptop_gaming.php',
        'VANPH' => 'laptop_van_phong.php',
        'DOHOA' => 'laptop_do_hoa.php',
        'MONGN' => 'laptop_mong_nhe.php',
        'SINHV' => 'laptop_sinh_vien.php',
    ];
    return $pages[$category] ?? 'danh_muc.php?loai=' . rawurlencode($category);
}

function store_header(string $title): void
{
    $user = current_user();
    $cartCount = array_sum(array_map('intval', $_SESSION['cart'] ?? []));
    $message = flash();
    ?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#111827">
<title><?= e($title) ?> · Laptop Shop</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/store.css">
</head>
<body>
<div class="topline">Tư vấn chọn máy phù hợp · Hỗ trợ khách hàng mỗi ngày</div>
<header class="site-header">
  <a class="brand" href="index.php"><span class="brand-mark">L</span><span>Laptop<span class="brand-accent">Shop</span><small>Công nghệ cho mọi hành trình</small></span></a>
  <form class="header-search" action="tim_kiem.php" method="get" role="search">
    <label class="sr-only" for="header-q">Tìm laptop</label>
    <input id="header-q" name="q" placeholder="Tìm tên máy, hãng, cấu hình..." value="<?= e($_GET['q'] ?? '') ?>">
    <button aria-label="Tìm kiếm">⌕</button>
  </form>
  <nav class="header-actions" aria-label="Điều hướng chính">
    <a class="nav-link" href="index.php#danh-muc"><span aria-hidden="true">▦</span> Danh mục</a>
    <?php if ($user): ?>
      <a class="nav-link" href="lich_su.php"><span aria-hidden="true">◷</span> Đơn hàng</a>
      <a class="nav-link" href="chat.php"><span aria-hidden="true">◌</span> Hỗ trợ</a>
      <a class="nav-link account-link" href="dang_xuat.php"><?= e($user['ho_ten']) ?> · Thoát</a>
    <?php else: ?>
      <a class="nav-link" href="dang_nhap.php">Đăng nhập</a>
    <?php endif; ?>
    <a class="cart-link" href="gio_hang.php" aria-label="Giỏ hàng, <?= $cartCount ?> sản phẩm"><span aria-hidden="true">🛒</span><span>Giỏ hàng</span><b><?= $cartCount ?></b></a>
  </nav>
</header>
<?php if ($message): ?>
<div class="notice-wrap"><div class="notice <?= e($message[0]) ?>" role="status"><?= e($message[1]) ?></div></div>
<?php endif; ?>
<main>
<?php
}

function store_footer(): void
{
    ?>
</main>
<footer class="site-footer">
  <div class="footer-inner">
    <a class="brand footer-brand" href="index.php"><span class="brand-mark">L</span><span>Laptop<span class="brand-accent">Shop</span><small>Công nghệ cho mọi hành trình</small></span></a>
    <p>Chọn laptop phù hợp, mua sắm dễ dàng và nhận tư vấn khi bạn cần.</p>
    <a href="credits.php">Nguồn và giấy phép ảnh <span aria-hidden="true">→</span></a>
  </div>
  <div class="copyright">© <?= date('Y') ?> Laptop Shop · Trải nghiệm mua sắm công nghệ</div>
</footer>
</body>
</html>
<?php
}

function render_product_card(array $product): void
{
    ?>
<article class="product-card">
  <a class="product-photo" href="chi_tiet.php?id=<?= (int) $product['ma_laptop'] ?>">
    <img src="<?= e(store_image($product['hinh_anh'] ?? null, $product['ma_loai'] ?? null)) ?>" alt="<?= e($product['ten_laptop']) ?>" loading="lazy">
    <?php if ((int) $product['so_luong'] <= 0): ?><span class="stock-label">Tạm hết hàng</span><?php endif; ?>
  </a>
  <div class="product-info">
    <?php if (!empty($product['ten_loai'])): ?><span class="product-category"><?= e($product['ten_loai']) ?></span><?php endif; ?>
    <h3><a href="chi_tiet.php?id=<?= (int) $product['ma_laptop'] ?>"><?= e($product['ten_laptop']) ?></a></h3>
    <p class="product-spec"><?= e(implode(' · ', array_filter([$product['cpu'] ?? '', $product['ram'] ?? '', $product['o_cung'] ?? '']))) ?></p>
    <div class="product-bottom">
      <strong class="price"><?= money($product['gia_ban']) ?></strong>
      <a class="icon-link" href="chi_tiet.php?id=<?= (int) $product['ma_laptop'] ?>" aria-label="Xem <?= e($product['ten_laptop']) ?>">→</a>
    </div>
  </div>
</article>
<?php
}
