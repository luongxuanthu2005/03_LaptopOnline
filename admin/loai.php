<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    try {
        if ($act === 'them' || $act === 'sua') {
            $ma  = strtoupper(trim($_POST['ma_loai'] ?? ''));
            $ten = trim($_POST['ten_loai'] ?? '');
            if (!preg_match('/^[A-Z0-9]{5}$/', $ma)) {
                throw new RuntimeException('Mã loại phải gồm đúng 5 ký tự chữ hoặc số.');
            }
            if ($ten === '') {
                throw new RuntimeException('Hãy nhập tên loại.');
            }
            if ($act === 'them') {
                $pdo->prepare('INSERT INTO loai_laptop (ma_loai, ten_loai) VALUES (?, ?)')->execute([$ma, $ten]);
                flash("Đã thêm loại $ma.");
            } else {
                $pdo->prepare('UPDATE loai_laptop SET ten_loai = ? WHERE ma_loai = ?')->execute([$ten, $ma]);
                flash("Đã cập nhật loại $ma.");
            }
        } elseif ($act === 'xoa') {
            $pdo->prepare('DELETE FROM loai_laptop WHERE ma_loai = ?')->execute([$_POST['ma_loai'] ?? '']);
            flash('Đã xóa loại laptop.');
        }
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
    } catch (PDOException $ex) {
        flash(db_error($ex, [
            1062 => 'Mã loại hoặc tên loại đã tồn tại.',
            1451 => 'Loại này đang có laptop nên chưa thể xóa. Hãy chuyển hoặc xóa các laptop đó trước.',
        ]), 'err');
    }
    redirect('loai.php');
}

$sua = null;
if (!empty($_GET['sua'])) {
    $st = $pdo->prepare('SELECT * FROM loai_laptop WHERE ma_loai = ?');
    $st->execute([$_GET['sua']]);
    $sua = $st->fetch() ?: null;
}

$rows = $pdo->query(
    'SELECT lo.ma_loai, lo.ten_loai, COUNT(l.ma_laptop) AS so_laptop
     FROM loai_laptop lo LEFT JOIN laptop l ON l.ma_loai = lo.ma_loai
     GROUP BY lo.ma_loai, lo.ten_loai ORDER BY lo.ten_loai'
)->fetchAll();

$title = 'Loại laptop';
require __DIR__ . '/includes/header.php';
?>
<h1>Loại laptop</h1>

<form class="panel" method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="<?= $sua ? 'sua' : 'them' ?>">
  <div class="grid">
    <div>
      <label for="ma">Mã loại (5 ký tự)</label>
      <input id="ma" name="ma_loai" maxlength="5" required pattern="[A-Za-z0-9]{5}"
             value="<?= e($sua['ma_loai'] ?? '') ?>" <?= $sua ? 'readonly' : '' ?>>
    </div>
    <div>
      <label for="ten">Tên loại</label>
      <input id="ten" name="ten_loai" maxlength="100" required value="<?= e($sua['ten_loai'] ?? '') ?>">
    </div>
  </div>
  <p style="margin:14px 0 0">
    <button class="btn"><?= $sua ? 'Lưu thay đổi' : 'Thêm loại' ?></button>
    <?php if ($sua): ?><a class="btn ghost" href="loai.php">Hủy</a><?php endif; ?>
  </p>
</form>

<h2>Danh sách loại</h2>
<div class="wrap">
<table>
  <thead><tr><th>Mã loại</th><th>Tên loại</th><th class="num">Số laptop</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['ma_loai']) ?></td>
      <td><?= e($r['ten_loai']) ?></td>
      <td class="num"><?= (int) $r['so_laptop'] ?></td>
      <td class="act">
        <a class="btn ghost sm" href="loai.php?sua=<?= e($r['ma_loai']) ?>">Sửa</a>
        <form method="post" onsubmit="return confirm('Xóa loại <?= e($r['ten_loai']) ?>?')">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="xoa">
          <input type="hidden" name="ma_loai" value="<?= e($r['ma_loai']) ?>">
          <button class="btn danger sm">Xóa</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="4" class="empty">Chưa có loại laptop nào. Hãy thêm loại đầu tiên ở trên.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
