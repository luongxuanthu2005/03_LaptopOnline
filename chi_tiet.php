<?php
require_once __DIR__ . '/includes/store.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$st = db()->prepare(
    'SELECT l.*, lo.ten_loai FROM laptop l JOIN loai_laptop lo ON lo.ma_loai = l.ma_loai WHERE l.ma_laptop = ?'
);
$st->execute([$id ?: 0]);
$product = $st->fetch();
if (!$product) {
    http_response_code(404);
    store_header('Không tìm thấy sản phẩm');
    ?>
    <section class="empty-state page-empty"><span aria-hidden="true">⌕</span><h1>Không tìm thấy laptop</h1><p>Sản phẩm có thể đã được gỡ khỏi cửa hàng.</p><a class="button button-primary" href="index.php">Về cửa hàng</a></section>
    <?php
    store_footer();
    exit;
}
$relatedStmt = db()->prepare(
    'SELECT l.*, lo.ten_loai FROM laptop l JOIN loai_laptop lo ON lo.ma_loai = l.ma_loai
     WHERE l.ma_loai = ? AND l.ma_laptop <> ? ORDER BY l.so_luong DESC LIMIT 4'
);
$relatedStmt->execute([$product['ma_loai'], $product['ma_laptop']]);
$related = $relatedStmt->fetchAll();
$specs = [
    'Hãng sản xuất' => $product['hang_san_xuat'],
    'Bộ vi xử lý' => $product['cpu'],
    'Bộ nhớ RAM' => $product['ram'],
    'Ổ cứng' => $product['o_cung'],
    'Đồ họa' => $product['card_do_hoa'],
    'Màn hình' => $product['man_hinh'],
    'Bảo hành' => (int) $product['bao_hanh'] . ' tháng',
];
store_header($product['ten_laptop']);
?>
<div class="breadcrumbs"><a href="index.php">Trang chủ</a><span>/</span><a href="index.php?loai=<?= e($product['ma_loai']) ?>"><?= e($product['ten_loai']) ?></a><span>/</span><span><?= e($product['ten_laptop']) ?></span></div>
<section class="detail-layout">
  <div class="detail-photo"><img src="<?= e(store_image($product['hinh_anh'], $product['ma_loai'])) ?>" alt="<?= e($product['ten_laptop']) ?>"></div>
  <div class="detail-info">
    <span class="product-category"><?= e($product['ten_loai']) ?> · <?= e($product['hang_san_xuat']) ?></span>
    <h1><?= e($product['ten_laptop']) ?></h1>
    <p class="detail-summary"><?= e($product['mo_ta']) ?></p>
    <div class="detail-price"><?= money($product['gia_ban']) ?></div>
    <div class="availability <?= (int) $product['so_luong'] > 0 ? 'available' : 'unavailable' ?>">
      <span></span><?= (int) $product['so_luong'] > 0 ? 'Còn hàng · ' . (int) $product['so_luong'] . ' sản phẩm' : 'Tạm hết hàng' ?>
    </div>
    <form class="add-cart-form" action="gio_hang.php" method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="them"><input type="hidden" name="ma_laptop" value="<?= (int) $product['ma_laptop'] ?>">
      <label class="quantity-label" for="quantity">Số lượng</label>
      <input id="quantity" name="so_luong" type="number" min="1" max="<?= max(1, (int) $product['so_luong']) ?>" value="1" <?= (int) $product['so_luong'] <= 0 ? 'disabled' : '' ?>>
      <button class="button button-primary" <?= (int) $product['so_luong'] <= 0 ? 'disabled' : '' ?>>Thêm vào giỏ hàng <span aria-hidden="true">→</span></button>
    </form>
    <p class="detail-note">Đơn hàng sẽ được cửa hàng xác nhận trước khi xử lý.</p>
  </div>
</section>
<section class="spec-panel">
  <div class="section-heading"><div><span class="eyebrow">Thông tin sản phẩm</span><h2>Cấu hình chi tiết</h2></div></div>
  <dl class="spec-list"><?php foreach ($specs as $label => $value): if (!$value) continue; ?><div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach; ?></dl>
</section>
<?php if ($related): ?>
<section class="section related-section"><div class="section-heading"><div><span class="eyebrow">Có thể bạn sẽ thích</span><h2>Laptop cùng danh mục</h2></div></div><div class="product-grid"><?php foreach ($related as $item) { render_product_card($item); } ?></div></section>
<?php endif; ?>
<?php store_footer(); ?>
