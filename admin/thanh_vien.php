<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act  = $_POST['action'] ?? '';
    $user = $_POST['ten_dang_nhap'] ?? '';
    try {
        if ($act === 'reset') {
            $new = substr(bin2hex(random_bytes(6)), 0, 10);
            $st = $pdo->prepare("UPDATE thanh_vien SET mat_khau = ? WHERE ten_dang_nhap = ? AND vai_tro = 'khach_hang'");
            $st->execute([password_hash($new, PASSWORD_DEFAULT), $user]);
            if ($st->rowCount() === 0) {
                throw new RuntimeException('Không tìm thấy khách hàng.');
            }
            flash("Mật khẩu mới của $user là: $new (chỉ hiển thị một lần, hãy gửi cho khách hàng).");
        } elseif ($act === 'xoa') {
            $st = $pdo->prepare("DELETE FROM thanh_vien WHERE ten_dang_nhap = ? AND vai_tro = 'khach_hang'");
            $st->execute([$user]);
            flash($st->rowCount() ? "Đã xóa tài khoản $user." : 'Không tìm thấy khách hàng.', $st->rowCount() ? 'ok' : 'err');
        }
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
    } catch (PDOException $ex) {
        flash(db_error($ex, [
            1451 => 'Khách hàng này đã có giỏ hàng hoặc tin nhắn nên không thể xóa.',
        ]), 'err');
    }
    redirect('thanh_vien.php');
}

$q = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';
$st = $pdo->prepare(
    "SELECT tv.ten_dang_nhap, tv.ho_ten, tv.gioi_tinh, tv.so_dien_thoai, tv.dia_chi, tv.vai_tro,
            (SELECT COUNT(*) FROM gio_hang g WHERE g.ten_dang_nhap = tv.ten_dang_nhap) AS so_gio,
            (SELECT COUNT(*) FROM gio_hang g WHERE g.ten_dang_nhap = tv.ten_dang_nhap AND g.trang_thai = 'da_duyet') AS so_da_mua
     FROM thanh_vien tv
     WHERE tv.ten_dang_nhap LIKE ? OR tv.ho_ten LIKE ? OR tv.so_dien_thoai LIKE ?
     ORDER BY tv.vai_tro DESC, tv.ho_ten"
);
$st->execute([$like, $like, $like]);
$rows = $st->fetchAll();

$title = 'Thành viên';
require __DIR__ . '/includes/header.php';
?>
<h1>Thành viên</h1>
<form class="bar" method="get">
  <input name="q" placeholder="Tìm theo tên, tên đăng nhập hoặc số điện thoại" value="<?= e($q) ?>" style="min-width:320px" aria-label="Tìm kiếm">
  <button class="btn ghost">Tìm</button>
</form>
<div class="wrap">
<table>
  <thead><tr><th>Tên đăng nhập</th><th>Họ tên</th><th>Liên hệ</th><th class="num">Giỏ hàng</th><th class="num">Đã mua</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $isKhach = $r['vai_tro'] === 'khach_hang'; ?>
    <tr>
      <td><?= e($r['ten_dang_nhap']) ?><?= $isKhach ? '' : ' <span class="tag da_duyet">Quản trị</span>' ?></td>
      <td><?= e($r['ho_ten']) ?><br><span class="hint"><?= e($r['gioi_tinh']) ?></span></td>
      <td><?= e($r['so_dien_thoai']) ?><br><span class="hint"><?= e($r['dia_chi']) ?></span></td>
      <td class="num"><?= (int) $r['so_gio'] ?></td>
      <td class="num"><?= (int) $r['so_da_mua'] ?></td>
      <td class="act">
        <?php if ($isKhach): ?>
          <form method="post" onsubmit="return confirm('Đặt lại mật khẩu cho <?= e($r['ten_dang_nhap']) ?>?')">
            <?= csrf_field() ?><input type="hidden" name="action" value="reset">
            <input type="hidden" name="ten_dang_nhap" value="<?= e($r['ten_dang_nhap']) ?>">
            <button class="btn ghost sm">Đặt lại mật khẩu</button>
          </form>
          <form method="post" onsubmit="return confirm('Xóa tài khoản <?= e($r['ten_dang_nhap']) ?>?')">
            <?= csrf_field() ?><input type="hidden" name="action" value="xoa">
            <input type="hidden" name="ten_dang_nhap" value="<?= e($r['ten_dang_nhap']) ?>">
            <button class="btn danger sm">Xóa</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="empty">Không tìm thấy thành viên nào.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
