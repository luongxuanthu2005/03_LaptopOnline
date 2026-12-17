<?php
require_once __DIR__ . '/includes/store.php';

$pdo = db();
$requestedCategory = is_string($_GET['loai'] ?? null) ? trim($_GET['loai']) : '';
$categoryStmt = $pdo->prepare(
    'SELECT lo.ma_loai, lo.ten_loai, COUNT(l.ma_laptop) AS so_laptop
     FROM loai_laptop lo LEFT JOIN laptop l ON l.ma_loai = lo.ma_loai
     WHERE lo.ma_loai = ?
     GROUP BY lo.ma_loai, lo.ten_loai'
);
$categoryStmt->execute([$requestedCategory]);
$category = $categoryStmt->fetch();

if (!$category) {
    http_response_code(404);
    store_header('Không tìm thấy danh mục');
    ?>
    <section class="empty-state page-empty"><span aria-hidden="true">⌕</span><h1>Không tìm thấy danh mục</h1><p>Danh mục này không tồn tại hoặc đã được gỡ.</p><a class="button button-primary" href="index.php#danh-muc">Xem danh mục laptop</a></section>
    <?php
    store_footer();
    exit;
}

if (basename($_SERVER['SCRIPT_NAME']) === 'danh_muc.php') {
    redirect(store_category_url($category['ma_loai']));
}

$categories = $pdo->query(
    'SELECT lo.ma_loai, lo.ten_loai, COUNT(l.ma_laptop) AS so_laptop
     FROM loai_laptop lo LEFT JOIN laptop l ON l.ma_loai = lo.ma_loai
     GROUP BY lo.ma_loai, lo.ten_loai ORDER BY lo.ten_loai'
)->fetchAll();
$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$min = is_string($_GET['gia_tu'] ?? null) ? trim($_GET['gia_tu']) : '';
$max = is_string($_GET['gia_den'] ?? null) ? trim($_GET['gia_den']) : '';
$sortOptions = ['popular', 'price-asc', 'price-desc', 'newest'];
$requestedSort = is_string($_GET['sap_xep'] ?? null) ? $_GET['sap_xep'] : '';
$sort = in_array($requestedSort, $sortOptions, true) ? $requestedSort : 'popular';
$orderBy = [
    'popular' => 'l.so_luong DESC, l.ma_laptop DESC',
    'price-asc' => 'l.gia_ban ASC, l.ma_laptop DESC',
    'price-desc' => 'l.gia_ban DESC, l.ma_laptop DESC',
    'newest' => 'l.ma_laptop DESC',
][$sort];

$conditions = ['l.ma_loai = ?'];
$params = [$category['ma_loai']];
if ($q !== '') {
    $conditions[] = '(l.ten_laptop LIKE ? OR l.hang_san_xuat LIKE ? OR l.cpu LIKE ? OR l.ram LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($min !== '' && is_numeric($min) && (float) $min >= 0) {
    $conditions[] = 'l.gia_ban >= ?';
    $params[] = (float) $min;
}
if ($max !== '' && is_numeric($max) && (float) $max >= 0) {
    $conditions[] = 'l.gia_ban <= ?';
    $params[] = (float) $max;
}
$productsStmt = $pdo->prepare(
    'SELECT l.*, lo.ten_loai FROM laptop l
     JOIN loai_laptop lo ON lo.ma_loai = l.ma_loai
     WHERE ' . implode(' AND ', $conditions) . " ORDER BY $orderBy"
);
$productsStmt->execute($params);
$products = $productsStmt->fetchAll();

store_header($category['ten_loai']);
?>
<div class="breadcrumbs"><a href="index.php">Trang chủ</a><span>/</span><a href="index.php#danh-muc">Danh mục</a><span>/</span><span><?= e($category['ten_loai']) ?></span></div>
<section class="category-hero">
  <div>
    <span class="eyebrow">Khám phá theo nhu cầu</span>
    <h1><?= e($category['ten_loai']) ?></h1>
    <p><?= (int) $category['so_laptop'] ?> mẫu laptop được chọn lọc trong danh mục này. Dùng bộ lọc để tìm cấu hình và mức giá phù hợp.</p>
  </div>
  <a class="button button-outline" href="index.php#danh-muc">← Tất cả danh mục</a>
</section>
<nav class="category-tabs" aria-label="Danh mục laptop">
  <?php foreach ($categories as $item): ?>
    <a class="<?= $item['ma_loai'] === $category['ma_loai'] ? 'active' : '' ?>" href="<?= e(store_category_url($item['ma_loai'])) ?>"><?= e($item['ten_loai']) ?><span><?= (int) $item['so_laptop'] ?></span></a>
  <?php endforeach; ?>
</nav>
<section class="section category-catalog">
  <div class="section-heading catalog-heading">
    <div><span class="eyebrow">Danh mục sản phẩm</span><h2><?= $q !== '' ? 'Kết quả tìm kiếm' : e($category['ten_loai']) ?></h2></div>
    <span class="result-count"><?= count($products) ?> sản phẩm</span>
  </div>
  <form class="filter-panel" method="get" action="<?= e(basename($_SERVER['SCRIPT_NAME'])) ?>">
    <input type="hidden" name="loai" value="<?= e($category['ma_loai']) ?>">
    <label class="filter-search"><span class="sr-only">Từ khóa</span><span aria-hidden="true">⌕</span><input name="q" value="<?= e($q) ?>" placeholder="Tìm tên, hãng hoặc cấu hình"></label>
    <label class="price-filter"><span class="sr-only">Giá từ</span><input name="gia_tu" inputmode="numeric" type="number" min="0" placeholder="Giá từ" value="<?= e($min) ?>"><span>—</span><span class="sr-only">Giá đến</span><input name="gia_den" inputmode="numeric" type="number" min="0" placeholder="Giá đến" value="<?= e($max) ?>"></label>
    <label><span class="sr-only">Sắp xếp</span><select name="sap_xep"><option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Gợi ý</option><option value="price-asc" <?= $sort === 'price-asc' ? 'selected' : '' ?>>Giá thấp đến cao</option><option value="price-desc" <?= $sort === 'price-desc' ? 'selected' : '' ?>>Giá cao đến thấp</option><option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option></select></label>
    <button class="button button-primary">Lọc laptop</button>
  </form>
  <?php if ($products): ?>
    <div class="product-grid"><?php foreach ($products as $product) { render_product_card($product); } ?></div>
  <?php else: ?>
    <div class="empty-state"><span aria-hidden="true">⌕</span><h2>Chưa tìm thấy laptop phù hợp</h2><p>Hãy đổi từ khóa hoặc nới rộng khoảng giá.</p><a class="button button-primary" href="<?= e(store_category_url($category['ma_loai'])) ?>">Xóa bộ lọc</a></div>
  <?php endif; ?>
</section>
<?php store_footer(); ?>
