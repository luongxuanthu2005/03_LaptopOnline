<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $id = (int) ($_POST['ma_laptop'] ?? 0);
        $sl = (int) ($_POST['so_luong'] ?? 0);
        $pdo->prepare('CALL sp_nhap_kho(?, ?, ?)')->execute([$id, admin_name(), $sl]);
        flash("Đã nhập thêm $sl máy vào kho.");
    } catch (PDOException $ex) {
        flash(db_error($ex), 'err');
    }
    redirect('nhap_kho.php');
}

$laptops = $pdo->query('SELECT ma_laptop, ten_laptop, so_luong FROM laptop ORDER BY ten_laptop')->fetchAll();
$chon = (int) ($_GET['laptop'] ?? 0);

$lichSu = $pdo->query(
    'SELECT n.ma_nhap, n.ngay_nhap, n.so_luong_nhap, n.ten_dang_nhap, l.ten_laptop
     FROM nhap_kho n JOIN laptop l ON l.ma_laptop = n.ma_laptop
     ORDER BY n.ngay_nhap DESC, n.ma_nhap DESC LIMIT 30'
)->fetchAll();

$title = 'Nhập kho';
require __DIR__ . '/includes/header.php';
?>
<h1>Nhập kho</h1>
<p style="color:var(--muted);margin-top:-8px">Nhập thêm số lượng cho mẫu laptop đã có. Muốn thêm mẫu mới, hãy vào mục Laptop.</p>

<form class="panel" method="post">
  <?= csrf_field() ?>
  <div class="grid">
    <div class="wide">
      <label for="lt">Mẫu laptop</label>
      <select id="lt" name="ma_laptop" required>
        <option value="">Chọn mẫu laptop</option>
        <?php foreach ($laptops as $l): ?>
          <option value="<?= (int) $l['ma_laptop'] ?>" <?= $chon === (int) $l['ma_laptop'] ? 'selected' : '' ?>>
            <?= e($l['ten_laptop']) ?> (tồn <?= (int) $l['so_luong'] ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="sl">Số lượng nhập</label>
      <input id="sl" name="so_luong" type="number" min="1" required>
    </div>
  </div>
  <p style="margin:14px 0 0"><button class="btn">Nhập kho</button></p>
</form>

<h2>Lịch sử nhập kho gần đây</h2>
<div class="wrap">
<table>
  <thead><tr><th>Phiếu</th><th>Thời gian</th><th>Laptop</th><th class="num">Số lượng</th><th>Người nhập</th></tr></thead>
  <tbody>
  <?php foreach ($lichSu as $r): ?>
    <tr>
      <td>#<?= (int) $r['ma_nhap'] ?></td>
      <td><?= e(date('d/m/Y H:i', strtotime($r['ngay_nhap']))) ?></td>
      <td><?= e($r['ten_laptop']) ?></td>
      <td class="num">+<?= (int) $r['so_luong_nhap'] ?></td>
      <td><?= e($r['ten_dang_nhap']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$lichSu): ?><tr><td colspan="5" class="empty">Chưa có phiếu nhập kho nào.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
