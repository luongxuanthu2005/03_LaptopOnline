<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

$loais = $pdo->query('SELECT ma_loai, ten_loai FROM loai_laptop ORDER BY ten_loai')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    $back = 'laptop.php';
    try {
        if ($act === 'luu') {
            $id = (int) ($_POST['ma_laptop'] ?? 0);
            $f = [
                'ma_loai'       => trim($_POST['ma_loai'] ?? ''),
                'ten_laptop'    => trim($_POST['ten_laptop'] ?? ''),
                'hang_san_xuat' => trim($_POST['hang_san_xuat'] ?? ''),
                'cpu'           => trim($_POST['cpu'] ?? ''),
                'ram'           => trim($_POST['ram'] ?? ''),
                'o_cung'        => trim($_POST['o_cung'] ?? ''),
                'card_do_hoa'   => trim($_POST['card_do_hoa'] ?? ''),
                'man_hinh'      => trim($_POST['man_hinh'] ?? ''),
                'mo_ta'         => trim($_POST['mo_ta'] ?? ''),
                'bao_hanh'      => (int) ($_POST['bao_hanh'] ?? 12),
                'gia_ban'       => (int) ($_POST['gia_ban'] ?? 0),
            ];
            if ($f['ma_loai'] === '' || $f['ten_laptop'] === '' || $f['hang_san_xuat'] === '') {
                throw new RuntimeException('Hãy nhập loại, tên laptop và hãng sản xuất.');
            }
            if ($f['gia_ban'] <= 0) {
                throw new RuntimeException('Giá bán phải lớn hơn 0.');
            }
            if ($f['bao_hanh'] < 0) {
                throw new RuntimeException('Thời gian bảo hành không hợp lệ.');
            }
            $f['hinh_anh'] = upload_image('hinh_anh', $_POST['hinh_cu'] ?? null);

            if ($id > 0) {
                $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($f)));
                $pdo->prepare("UPDATE laptop SET $set WHERE ma_laptop = ?")
                    ->execute([...array_values($f), $id]);
                flash('Đã cập nhật laptop.');
            } else {
                $cols = implode(', ', array_keys($f));
                $qs   = implode(', ', array_fill(0, count($f), '?'));
                $pdo->prepare("INSERT INTO laptop ($cols, so_luong) VALUES ($qs, 0)")
                    ->execute(array_values($f));
                $newId = (int) $pdo->lastInsertId();
                $sl = (int) ($_POST['so_luong'] ?? 0);
                if ($sl > 0) {
                    // Ghi phiếu nhập kho cho số lượng ban đầu
                    $pdo->prepare('CALL sp_nhap_kho(?, ?, ?)')->execute([$newId, admin_name(), $sl]);
                }
                flash('Đã thêm laptop mới.');
            }
        } elseif ($act === 'xoa') {
            $id = (int) ($_POST['ma_laptop'] ?? 0);
            $st = $pdo->prepare('SELECT hinh_anh FROM laptop WHERE ma_laptop = ?');
            $st->execute([$id]);
            $hinh = $st->fetchColumn();
            $pdo->prepare('DELETE FROM laptop WHERE ma_laptop = ?')->execute([$id]);
            if ($hinh && is_file(__DIR__ . '/../assets/images/' . basename($hinh))) {
                @unlink(__DIR__ . '/../assets/images/' . basename($hinh));
            }
            flash('Đã xóa laptop.');
        }
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
        $back = !empty($_POST['ma_laptop']) ? 'laptop.php?sua=' . (int) $_POST['ma_laptop'] : 'laptop.php?them=1';
    } catch (PDOException $ex) {
        flash(db_error($ex, [
            1451 => 'Laptop này đã có trong giỏ hàng hoặc phiếu nhập kho nên không thể xóa.',
        ]), 'err');
    }
    redirect($back);
}

$formMode = isset($_GET['them']) || isset($_GET['sua']);
$sua = null;
if (isset($_GET['sua'])) {
    $st = $pdo->prepare('SELECT * FROM laptop WHERE ma_laptop = ?');
    $st->execute([(int) $_GET['sua']]);
    $sua = $st->fetch() ?: null;
    if (!$sua) {
        flash('Không tìm thấy laptop.', 'err');
        redirect('laptop.php');
    }
}
$v = fn(string $k, $d = '') => e($sua[$k] ?? $d);

$title = 'Laptop';
require __DIR__ . '/includes/header.php';

if ($formMode): ?>
<h1><?= $sua ? 'Sửa laptop' : 'Thêm laptop' ?></h1>
<form class="panel" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="luu">
  <input type="hidden" name="ma_laptop" value="<?= (int) ($sua['ma_laptop'] ?? 0) ?>">
  <input type="hidden" name="hinh_cu" value="<?= $v('hinh_anh') ?>">
  <div class="grid">
    <div class="wide">
      <label for="ten">Tên laptop</label>
      <input id="ten" name="ten_laptop" maxlength="200" required value="<?= $v('ten_laptop') ?>">
    </div>
    <div>
      <label for="loai">Loại</label>
      <select id="loai" name="ma_loai" required>
        <option value="">Chọn loại</option>
        <?php foreach ($loais as $lo): ?>
          <option value="<?= e($lo['ma_loai']) ?>" <?= ($sua['ma_loai'] ?? '') === $lo['ma_loai'] ? 'selected' : '' ?>><?= e($lo['ten_loai']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="hang">Hãng sản xuất</label>
      <input id="hang" name="hang_san_xuat" maxlength="100" required value="<?= $v('hang_san_xuat') ?>">
    </div>
    <div><label for="cpu">CPU</label><input id="cpu" name="cpu" value="<?= $v('cpu') ?>"></div>
    <div><label for="ram">RAM</label><input id="ram" name="ram" value="<?= $v('ram') ?>"></div>
    <div><label for="oc">Ổ cứng</label><input id="oc" name="o_cung" value="<?= $v('o_cung') ?>"></div>
    <div><label for="vga">Card đồ họa</label><input id="vga" name="card_do_hoa" value="<?= $v('card_do_hoa') ?>"></div>
    <div><label for="mh">Màn hình</label><input id="mh" name="man_hinh" value="<?= $v('man_hinh') ?>"></div>
    <div>
      <label for="gia">Giá bán (₫)</label>
      <input id="gia" name="gia_ban" type="number" min="1" step="1000" required value="<?= $v('gia_ban') ?>">
    </div>
    <div>
      <label for="bh">Bảo hành (tháng)</label>
      <input id="bh" name="bao_hanh" type="number" min="0" value="<?= $v('bao_hanh', 12) ?>">
    </div>
    <?php if (!$sua): ?>
    <div>
      <label for="sl">Số lượng nhập ban đầu</label>
      <input id="sl" name="so_luong" type="number" min="0" value="0">
      <div class="hint">Nếu lớn hơn 0, hệ thống tự ghi một phiếu nhập kho.</div>
    </div>
    <?php else: ?>
    <div>
      <label>Tồn kho hiện tại</label>
      <input value="<?= (int) $sua['so_luong'] ?>" readonly>
      <div class="hint">Muốn thay đổi, hãy dùng chức năng Nhập kho.</div>
    </div>
    <?php endif; ?>
    <div class="wide">
      <label for="mt">Mô tả</label>
      <textarea id="mt" name="mo_ta" rows="4"><?= $v('mo_ta') ?></textarea>
    </div>
    <div class="wide">
      <label for="anh">Hình ảnh (JPG, PNG, WebP, tối đa 2MB)</label>
      <?php if (!empty($sua['hinh_anh'])): ?>
        <img class="thumb" style="margin-bottom:8px" src="../assets/images/<?= $v('hinh_anh') ?>" alt="" onerror="this.style.visibility='hidden'">
      <?php endif; ?>
      <input id="anh" name="hinh_anh" type="file" accept="image/jpeg,image/png,image/webp">
    </div>
  </div>
  <p style="margin:16px 0 0">
    <button class="btn"><?= $sua ? 'Lưu thay đổi' : 'Thêm laptop' ?></button>
    <a class="btn ghost" href="laptop.php">Hủy</a>
  </p>
</form>

<?php else:
    $q  = trim($_GET['q'] ?? '');
    $lo = $_GET['loai'] ?? '';
    $st = $pdo->prepare(
        "SELECT l.*, lo.ten_loai FROM laptop l JOIN loai_laptop lo ON lo.ma_loai = l.ma_loai
         WHERE (l.ten_laptop LIKE ? OR l.hang_san_xuat LIKE ?) AND (? = '' OR l.ma_loai = ?)
         ORDER BY l.ma_laptop DESC"
    );
    $like = '%' . $q . '%';
    $st->execute([$like, $like, $lo, $lo]);
    $rows = $st->fetchAll();
?>
<h1>Laptop</h1>
<form class="bar" method="get">
  <input name="q" placeholder="Tìm theo tên hoặc hãng" value="<?= e($q) ?>" aria-label="Tìm kiếm">
  <select name="loai" aria-label="Lọc theo loại">
    <option value="">Tất cả loại</option>
    <?php foreach ($loais as $l): ?>
      <option value="<?= e($l['ma_loai']) ?>" <?= $lo === $l['ma_loai'] ? 'selected' : '' ?>><?= e($l['ten_loai']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn ghost">Lọc</button>
  <span class="grow"></span>
  <a class="btn" href="laptop.php?them=1">Thêm laptop</a>
</form>
<div class="wrap">
<table>
  <thead><tr><th></th><th>Tên laptop</th><th>Loại</th><th>Cấu hình</th><th class="num">Giá bán</th><th class="num">Tồn</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php if ($r['hinh_anh']): ?><img class="thumb" src="../assets/images/<?= e($r['hinh_anh']) ?>" alt="" onerror="this.style.visibility='hidden'"><?php endif; ?></td>
      <td><strong><?= e($r['ten_laptop']) ?></strong><br><span class="hint"><?= e($r['hang_san_xuat']) ?> · Bảo hành <?= (int) $r['bao_hanh'] ?> tháng</span></td>
      <td><?= e($r['ten_loai']) ?></td>
      <td class="hint"><?= e(implode(', ', array_filter([$r['cpu'], $r['ram'], $r['o_cung'], $r['card_do_hoa']]))) ?></td>
      <td class="num"><?= money($r['gia_ban']) ?></td>
      <td class="num <?= $r['so_luong'] <= 3 ? 'low' : '' ?>"><?= (int) $r['so_luong'] ?></td>
      <td class="act">
        <a class="btn ghost sm" href="laptop.php?sua=<?= (int) $r['ma_laptop'] ?>">Sửa</a>
        <form method="post" onsubmit="return confirm('Xóa laptop này?')">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="xoa">
          <input type="hidden" name="ma_laptop" value="<?= (int) $r['ma_laptop'] ?>">
          <button class="btn danger sm">Xóa</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="empty">Không tìm thấy laptop nào phù hợp.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php endif;
require __DIR__ . '/includes/footer.php'; ?>
