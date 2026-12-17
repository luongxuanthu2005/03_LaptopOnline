<?php
require_once __DIR__ . '/includes/store.php';
require_login();
$user = current_user();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $rawId = $_POST['ma_gio_hang'] ?? '';
    $id = is_scalar($rawId) ? (int) $rawId : 0;
    try {
        $st = $pdo->prepare('CALL sp_huy_gio_hang(?, ?)');
        $st->execute([$id, $user['ten_dang_nhap']]);
        while ($st->nextRowset()) {
        }
        flash("Đã hủy đơn hàng #$id.");
    } catch (PDOException $ex) {
        flash(db_error($ex), 'err');
    }
    redirect('lich_su.php');
}

$st = $pdo->prepare(
    'SELECT g.ma_gio_hang, g.ngay_dat, g.trang_thai, g.ngay_duyet, g.ly_do_khong_duyet,
            COALESCE(SUM(ct.so_luong * ct.don_gia), 0) AS tong,
            COUNT(ct.ma_laptop) AS so_mat_hang
     FROM gio_hang g LEFT JOIN chi_tiet_gio_hang ct ON ct.ma_gio_hang = g.ma_gio_hang
     WHERE g.ten_dang_nhap = ?
     GROUP BY g.ma_gio_hang, g.ngay_dat, g.trang_thai, g.ngay_duyet, g.ly_do_khong_duyet
     ORDER BY g.ngay_dat DESC'
);
$st->execute([$user['ten_dang_nhap']]);
$orders = $st->fetchAll();
$details = [];
if ($orders) {
    $ids = array_column($orders, 'ma_gio_hang');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $line = $pdo->prepare(
        "SELECT ct.ma_gio_hang, ct.so_luong, ct.don_gia, l.ten_laptop, l.hinh_anh, l.ma_laptop, l.ma_loai
         FROM chi_tiet_gio_hang ct JOIN laptop l ON l.ma_laptop = ct.ma_laptop
         WHERE ct.ma_gio_hang IN ($in) ORDER BY l.ten_laptop"
    );
    $line->execute($ids);
    foreach ($line->fetchAll() as $row) {
        $details[$row['ma_gio_hang']][] = $row;
    }
}
$statuses = ['cho_duyet' => 'Đang chờ xác nhận', 'da_duyet' => 'Đã xác nhận', 'khong_duyet' => 'Không thể xử lý', 'da_huy' => 'Đã hủy'];
store_header('Lịch sử đơn hàng');
?>
<section class="section history-page">
  <div class="section-heading"><div><span class="eyebrow">Đơn hàng của bạn</span><h1>Lịch sử mua hàng</h1></div><a class="text-link" href="index.php">Tiếp tục mua sắm →</a></div>
  <?php if (!$orders): ?><div class="empty-state"><span aria-hidden="true">◷</span><h2>Chưa có đơn hàng nào</h2><p>Những đơn hàng bạn đặt sẽ xuất hiện tại đây.</p><a class="button button-primary" href="index.php#san-pham">Xem laptop</a></div><?php endif; ?>
  <div class="order-list">
  <?php foreach ($orders as $order): ?>
    <article class="order-card">
      <div class="order-header"><div><span class="eyebrow">Đơn hàng #<?= (int) $order['ma_gio_hang'] ?></span><p>Đặt ngày <?= e(date('d/m/Y H:i', strtotime($order['ngay_dat']))) ?></p></div><span class="status-pill status-<?= e($order['trang_thai']) ?>"><?= e($statuses[$order['trang_thai']] ?? $order['trang_thai']) ?></span></div>
      <div class="order-lines">
        <?php foreach ($details[$order['ma_gio_hang']] ?? [] as $item): ?><div class="order-line"><img src="<?= e(store_image($item['hinh_anh'], $item['ma_loai'])) ?>" alt=""><div><a href="chi_tiet.php?id=<?= (int) $item['ma_laptop'] ?>"><?= e($item['ten_laptop']) ?></a><small><?= (int) $item['so_luong'] ?> × <?= money($item['don_gia']) ?></small></div><strong><?= money($item['so_luong'] * (float) $item['don_gia']) ?></strong></div><?php endforeach; ?>
      </div>
      <?php if ($order['ly_do_khong_duyet']): ?><p class="order-reason"><strong>Thông tin:</strong> <?= e($order['ly_do_khong_duyet']) ?></p><?php endif; ?>
      <div class="order-footer"><span><?= (int) $order['so_mat_hang'] ?> mặt hàng</span><strong>Tổng cộng: <?= money($order['tong']) ?></strong>
        <?php if ($order['trang_thai'] === 'cho_duyet'): ?><form method="post" onsubmit="return confirm('Bạn có chắc muốn hủy đơn hàng này?')"><?= csrf_field() ?><input type="hidden" name="ma_gio_hang" value="<?= (int) $order['ma_gio_hang'] ?>"><button class="button button-outline button-small">Hủy đơn</button></form><?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
</section>
<?php store_footer(); ?>
