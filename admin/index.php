<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

$choDuyet = (int) $pdo->query("SELECT COUNT(*) FROM gio_hang WHERE trang_thai = 'cho_duyet'")->fetchColumn();
$sapHet   = (int) $pdo->query('SELECT COUNT(*) FROM laptop WHERE so_luong <= 3')->fetchColumn();
$khach    = (int) $pdo->query("SELECT COUNT(*) FROM thanh_vien WHERE vai_tro = 'khach_hang'")->fetchColumn();
$doanhThu = (float) $pdo->query(
    'SELECT COALESCE(SUM(doanh_thu), 0) FROM v_doanh_thu_thang
     WHERE nam = YEAR(NOW()) AND thang = MONTH(NOW())'
)->fetchColumn();

$moi = $pdo->query(
    "SELECT * FROM v_tong_tien_gio_hang WHERE trang_thai = 'cho_duyet'
     ORDER BY ngay_dat DESC LIMIT 5"
)->fetchAll();

$hetHang = $pdo->query(
    'SELECT ma_laptop, ten_laptop, so_luong FROM laptop
     WHERE so_luong <= 3 ORDER BY so_luong, ten_laptop LIMIT 8'
)->fetchAll();

$title = 'Tổng quan';
require __DIR__ . '/includes/header.php';
?>
<h1>Tổng quan</h1>

<div class="stats">
  <div><b><?= $choDuyet ?></b><span>Giỏ hàng chờ duyệt</span></div>
  <div><b><?= money($doanhThu) ?></b><span>Doanh thu tháng <?= date('m/Y') ?></span></div>
  <div><b><?= $sapHet ?></b><span>Laptop còn từ 3 máy trở xuống</span></div>
  <div><b><?= $khach ?></b><span>Khách hàng</span></div>
</div>

<h2>Giỏ hàng chờ duyệt mới nhất</h2>
<div class="wrap">
<table>
  <thead><tr><th>Mã</th><th>Khách hàng</th><th>Ngày đặt</th><th class="num">Tổng tiền</th></tr></thead>
  <tbody>
  <?php foreach ($moi as $g): ?>
    <tr>
      <td>#<?= (int) $g['ma_gio_hang'] ?></td>
      <td><?= e($g['ten_dang_nhap']) ?></td>
      <td><?= e(date('d/m/Y H:i', strtotime($g['ngay_dat']))) ?></td>
      <td class="num"><?= money($g['tong_tien']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$moi): ?><tr><td colspan="4" class="empty">Không có giỏ hàng nào đang chờ duyệt.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php if ($choDuyet): ?><p><a class="btn" href="gio_hang.php">Duyệt giỏ hàng</a></p><?php endif; ?>

<h2>Laptop sắp hết hàng</h2>
<div class="wrap">
<table>
  <thead><tr><th>Mã</th><th>Tên laptop</th><th class="num">Tồn kho</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($hetHang as $l): ?>
    <tr>
      <td><?= (int) $l['ma_laptop'] ?></td>
      <td><?= e($l['ten_laptop']) ?></td>
      <td class="num <?= $l['so_luong'] == 0 ? 'low' : '' ?>"><?= (int) $l['so_luong'] ?></td>
      <td class="act"><a class="btn ghost sm" href="nhap_kho.php?laptop=<?= (int) $l['ma_laptop'] ?>">Nhập kho</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$hetHang): ?><tr><td colspan="4" class="empty">Tất cả laptop đều còn nhiều hơn 3 máy.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
