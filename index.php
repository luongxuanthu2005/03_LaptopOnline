<?php
require_once __DIR__ . '/includes/store.php';

$pdo = db();
$categories = $pdo->query(
    'SELECT lo.ma_loai, lo.ten_loai, COUNT(l.ma_laptop) AS so_laptop
     FROM loai_laptop lo LEFT JOIN laptop l ON l.ma_loai = lo.ma_loai
     GROUP BY lo.ma_loai, lo.ten_loai ORDER BY lo.ten_loai'
)->fetchAll();
$totalProducts = (int) $pdo->query('SELECT COUNT(*) FROM laptop')->fetchColumn();

store_header('Cửa hàng laptop');
?>
<section class="hero">
  <div class="hero-copy">
    <span class="eyebrow"><span class="eyebrow-dot"></span> Laptop cho mọi nhu cầu</span>
    <h1>Tìm chiếc máy<br>đúng với <span>hành trình</span> của bạn.</h1>
    <p>Từ học tập, công việc đến gaming và sáng tạo — khám phá cấu hình phù hợp với bạn.</p>
    <a class="button button-light" href="#danh-muc">Khám phá danh mục <span aria-hidden="true">↓</span></a>
    <div class="hero-stats"><div><strong><?= $totalProducts ?>+</strong><span>lựa chọn laptop</span></div><i></i><div><strong>5</strong><span>danh mục nổi bật</span></div></div>
  </div>
  <div class="hero-visual" aria-hidden="true">
    <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div>
    <div class="hero-glow"></div>
    <img src="assets/images/laptop-placeholder.svg" alt="">
    <span class="visual-tag tag-top">Hiệu năng bứt phá</span><span class="visual-tag tag-bottom">Chọn máy dễ dàng</span>
  </div>
</section>

<section class="section category-section" id="danh-muc">
  <div class="section-heading">
    <div><span class="eyebrow">Chọn theo nhu cầu</span><h2>Danh mục laptop</h2></div>
    <a class="text-link" href="tim_kiem.php">Tìm tất cả laptop <span aria-hidden="true">→</span></a>
  </div>
  <div class="category-grid">
    <?php
    $icons = ['gaming' => '⌁', 'văn phòng' => '▤', 'đồ họa' => '✳', 'mỏng nhẹ' => '◒', 'sinh viên' => '⌂'];
    foreach ($categories as $i => $item):
        $key = mb_strtolower($item['ten_loai'], 'UTF-8');
        $icon = '▣';
        foreach ($icons as $match => $symbol) {
            if (strpos($key, $match) !== false) {
                $icon = $symbol;
                break;
            }
        }
    ?>
    <a class="category-tile" href="<?= e(store_category_url($item['ma_loai'])) ?>">
      <span class="category-icon"><?= e($icon) ?></span><span><strong><?= e($item['ten_loai']) ?></strong><small><?= (int) $item['so_laptop'] ?> sản phẩm</small></span><b aria-hidden="true">↗</b>
    </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="service-strip">
  <div><span>✓</span><p><strong>Tư vấn tận tâm</strong><small>Chọn cấu hình theo nhu cầu</small></p></div>
  <div><span>◇</span><p><strong>Thông tin rõ ràng</strong><small>Giá và cấu hình minh bạch</small></p></div>
  <div><span>↗</span><p><strong>Hỗ trợ sau mua</strong><small>Kết nối nhanh với cửa hàng</small></p></div>
</section>
<?php store_footer(); ?>
