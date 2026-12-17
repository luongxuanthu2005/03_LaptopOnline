<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

$trangThai = [
    'cho_duyet'   => 'Chờ duyệt',
    'da_duyet'    => 'Đã duyệt',
    'khong_duyet' => 'Không duyệt',
    'da_huy'      => 'Đã hủy',
];
$tt = $_GET['tt'] ?? 'cho_duyet';
if (!isset($trangThai[$tt])) {
    $tt = 'cho_duyet';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ids = array_values(array_unique(array_filter(array_map('intval', $_POST['ids'] ?? []))));
    $act = $_POST['action'] ?? '';
    $ly  = trim($_POST['ly_do'] ?? '');

    if (!$ids) {
        flash('Hãy chọn ít nhất một giỏ hàng.', 'err');
    } elseif ($act === 'khong_duyet' && $ly === '') {
        flash('Hãy nhập lý do khi không duyệt giỏ hàng.', 'err');
    } elseif ($act === 'duyet' || $act === 'khong_duyet') {
        $ok = 0;
        $loi = [];
        foreach ($ids as $id) {
            try {
                if ($act === 'duyet') {
                    $pdo->prepare('CALL sp_duyet_gio_hang(?, ?)')->execute([$id, admin_name()]);
                } else {
                    $pdo->prepare('CALL sp_khong_duyet_gio_hang(?, ?, ?)')->execute([$id, admin_name(), $ly]);
                }
                $ok++;
            } catch (PDOException $ex) {
                $loi[] = "Giỏ #$id: " . db_error($ex);
            }
        }
        $viec = $act === 'duyet' ? 'duyệt' : 'từ chối';
        $msg = $ok ? "Đã $viec $ok giỏ hàng." : '';
        if ($loi) {
            $msg .= ($msg ? ' ' : '') . implode(' ', $loi);
        }
        flash($msg, $loi ? 'err' : 'ok');
    }
    redirect('gio_hang.php?tt=' . $tt);
}

$st = $pdo->prepare(
    'SELECT g.ma_gio_hang, g.ten_dang_nhap, g.ngay_dat, g.trang_thai, g.quan_tri_vien_duyet,
            g.ngay_duyet, g.ly_do_khong_duyet, tv.ho_ten,
            COALESCE(SUM(ct.so_luong * ct.don_gia), 0) AS tong
     FROM gio_hang g
     JOIN thanh_vien tv ON tv.ten_dang_nhap = g.ten_dang_nhap
     LEFT JOIN chi_tiet_gio_hang ct ON ct.ma_gio_hang = g.ma_gio_hang
     WHERE g.trang_thai = ?
     GROUP BY g.ma_gio_hang, g.ten_dang_nhap, g.ngay_dat, g.trang_thai, g.quan_tri_vien_duyet,
              g.ngay_duyet, g.ly_do_khong_duyet, tv.ho_ten
     ORDER BY g.ngay_dat DESC'
);
$st->execute([$tt]);
$carts = $st->fetchAll();

$items = [];
if ($carts) {
    $ids = array_column($carts, 'ma_gio_hang');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $q = $pdo->prepare(
        "SELECT ct.ma_gio_hang, l.ten_laptop, ct.so_luong, ct.don_gia, l.so_luong AS ton
         FROM chi_tiet_gio_hang ct JOIN laptop l ON l.ma_laptop = ct.ma_laptop
         WHERE ct.ma_gio_hang IN ($in) ORDER BY l.ten_laptop"
    );
    $q->execute($ids);
    foreach ($q->fetchAll() as $it) {
        $items[$it['ma_gio_hang']][] = $it;
    }
}
$canAct = $tt === 'cho_duyet';

$title = 'Duyệt giỏ hàng';
require __DIR__ . '/includes/header.php';
?>
<h1>Duyệt giỏ hàng</h1>

<div class="tabs">
  <?php foreach ($trangThai as $k => $label): ?>
    <a href="gio_hang.php?tt=<?= $k ?>" class="<?= $tt === $k ? 'on' : '' ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div>

<form method="post">
  <?= csrf_field() ?>
  <div class="wrap">
  <table>
    <thead>
      <tr>
        <?php if ($canAct): ?><th><input type="checkbox" id="all" aria-label="Chọn tất cả"></th><?php endif; ?>
        <th>Mã</th><th>Khách hàng</th><th>Ngày đặt</th><th>Chi tiết</th><th class="num">Tổng tiền</th>
        <?php if (!$canAct): ?><th>Xử lý</th><?php endif; ?>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($carts as $g): $list = $items[$g['ma_gio_hang']] ?? []; ?>
      <tr>
        <?php if ($canAct): ?><td><input type="checkbox" name="ids[]" value="<?= (int) $g['ma_gio_hang'] ?>" aria-label="Chọn giỏ #<?= (int) $g['ma_gio_hang'] ?>"></td><?php endif; ?>
        <td>#<?= (int) $g['ma_gio_hang'] ?></td>
        <td><?= e($g['ho_ten']) ?><br><span class="hint"><?= e($g['ten_dang_nhap']) ?></span></td>
        <td><?= e(date('d/m/Y H:i', strtotime($g['ngay_dat']))) ?></td>
        <td>
          <details>
            <summary><?= count($list) ?> sản phẩm</summary>
            <ul>
              <?php foreach ($list as $it): ?>
                <li>
                  <?= e($it['ten_laptop']) ?> × <?= (int) $it['so_luong'] ?>
                  (<?= money($it['don_gia']) ?>)
                  <?php if ($canAct && $it['ton'] < $it['so_luong']): ?>
                    <span class="low">· tồn kho chỉ còn <?= (int) $it['ton'] ?></span>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          </details>
        </td>
        <td class="num"><?= money($g['tong']) ?></td>
        <?php if (!$canAct): ?>
          <td>
            <span class="tag <?= e($g['trang_thai']) ?>"><?= e($trangThai[$g['trang_thai']]) ?></span>
            <?php if ($g['quan_tri_vien_duyet']): ?>
              <div class="hint"><?= e($g['quan_tri_vien_duyet']) ?><?= $g['ngay_duyet'] ? ' · ' . e(date('d/m/Y H:i', strtotime($g['ngay_duyet']))) : '' ?></div>
            <?php endif; ?>
            <?php if ($g['ly_do_khong_duyet']): ?><div class="hint">Lý do: <?= e($g['ly_do_khong_duyet']) ?></div><?php endif; ?>
          </td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
    <?php if (!$carts): ?>
      <tr><td colspan="7" class="empty">Không có giỏ hàng nào ở trạng thái "<?= e($trangThai[$tt]) ?>".</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>

  <?php if ($canAct && $carts): ?>
  <div class="panel" style="margin-top:14px">
    <div class="bar" style="margin:0">
      <button class="btn" name="action" value="duyet">Duyệt các giỏ đã chọn</button>
      <span class="grow"></span>
      <input name="ly_do" maxlength="255" placeholder="Lý do không duyệt" aria-label="Lý do không duyệt" style="min-width:260px">
      <button class="btn danger" name="action" value="khong_duyet">Không duyệt</button>
    </div>
    <div class="hint" style="margin-top:8px">Khi duyệt, hệ thống tự trừ tồn kho. Giỏ hàng đã duyệt hoặc đã từ chối không thể sửa lại.</div>
  </div>
  <?php endif; ?>
</form>

<script>
const all = document.getElementById('all');
if (all) all.addEventListener('change', () =>
  document.querySelectorAll('input[name="ids[]"]').forEach(c => c.checked = all.checked));
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
