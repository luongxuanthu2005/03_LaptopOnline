<?php
require_once __DIR__ . '/includes/store.php';

$pdo = db();
$categories = $pdo->query(
    'SELECT lo.ma_loai, lo.ten_loai FROM loai_laptop lo ORDER BY lo.ten_loai'
)->fetchAll();
$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$category = is_string($_GET['loai'] ?? null) ? trim($_GET['loai']) : '';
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

$conditions = [];
$params = [];
if ($q !== '') {
    $conditions[] = '(l.ten_laptop LIKE ? OR l.hang_san_xuat LIKE ? OR l.cpu LIKE ? OR l.ram LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($category !== '') {
    $conditions[] = 'l.ma_loai = ?';
    $params[] = $category;
}
if ($min !== '' && is_numeric($min) && (float) $min >= 0) {
    $conditions[] = 'l.gia_ban >= ?';
    $params[] = (float) $min;
}
if ($max !== '' && is_numeric($max) && (float) $max >= 0) {
    $conditions[] = 'l.gia_ban <= ?';
    $params[] = (float) $max;
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$productsStmt = $pdo->prepare(
    "SELECT l.*, lo.ten_loai FROM laptop l
     JOIN loai_laptop lo ON lo.ma_loai = l.ma_loai
     $where ORDER BY $orderBy"
);
$productsStmt->execute($params);
$products = $productsStmt->fetchAll();

store_header('Tìm kiếm laptop');
?>
<div class="breadcrumbs"><a href="index.php">Trang chủ</a><span>/</span><span>Tìm kiếm laptop</span></div>
<section class="section search-page">
  <div class="section-heading catalog-heading">
    <div><span class="eyebrow">Tìm đúng sản phẩm</span><h1>Tìm kiếm laptop</h1></div>
    <span class="result-count"><?= count($products) ?> sản phẩm</span>
  </div>
  <form class="filter-panel" method="get" action="tim_kiem.php">
    <label class="filter-search"><span class="sr-only">Từ khóa</span><span aria-hidden="true">⌕</span><input name="q" value="<?= e($q) ?>" placeholder="Tìm tên, hãng hoặc cấu hình"></label>
    <label><span class="sr-only">Danh mục</span><select name="loai"><option value="">Tất cả danh mục</option><?php foreach ($categories as $item): ?><option value="<?= e($item['ma_loai']) ?>" <?= $category === $item['ma_loai'] ? 'selected' : '' ?>><?= e($item['ten_loai']) ?></option><?php endforeach; ?></select></label>
    <label class="price-filter"><span class="sr-only">Giá từ</span><input name="gia_tu" inputmode="numeric" type="number" min="0" placeholder="Giá từ" value="<?= e($min) ?>"><span>—</span><span class="sr-only">Giá đến</span><input name="gia_den" inputmode="numeric" type="number" min="0" placeholder="Giá đến" value="<?= e($max) ?>"></label>
    <label><span class="sr-only">Sắp xếp</span><select name="sap_xep"><option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Gợi ý</option><option value="price-asc" <?= $sort === 'price-asc' ? 'selected' : '' ?>>Giá thấp đến cao</option><option value="price-desc" <?= $sort === 'price-desc' ? 'selected' : '' ?>>Giá cao đến thấp</option><option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option></select></label>
    <button class="button button-primary">Tìm kiếm</button>
  </form>
  <?php if ($products): ?>
    <div class="product-grid"><?php foreach ($products as $product) { render_product_card($product); } ?></div>
  <?php else: ?>
    <div class="empty-state"><span aria-hidden="true">⌕</span><h2>Chưa tìm thấy laptop phù hợp</h2><p>Hãy đổi từ khóa hoặc điều chỉnh các bộ lọc.</p><a class="button button-primary" href="tim_kiem.php">Xem tất cả laptop</a></div>
  <?php endif; ?>
</section>
<?php store_footer(); ?>
