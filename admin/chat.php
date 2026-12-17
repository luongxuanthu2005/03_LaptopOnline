<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();
$me = admin_name();

function khach_hop_le(PDO $pdo, string $u): bool
{
    $st = $pdo->prepare("SELECT 1 FROM thanh_vien WHERE ten_dang_nhap = ? AND vai_tro = 'khach_hang'");
    $st->execute([$u]);
    return (bool) $st->fetchColumn();
}

function in_tin_nhan(PDO $pdo, string $me, string $with): void
{
    $st = $pdo->prepare(
        'SELECT nguoi_gui, noi_dung, thoi_gian_gui FROM tin_nhan
         WHERE (nguoi_gui = ? AND nguoi_nhan = ?) OR (nguoi_gui = ? AND nguoi_nhan = ?)
         ORDER BY ma_tin_nhan DESC LIMIT 200'
    );
    $st->execute([$me, $with, $with, $me]);
    $rows = array_reverse($st->fetchAll());
    foreach ($rows as $m) {
        $mine = $m['nguoi_gui'] === $me;
        echo '<div class="bubble' . ($mine ? ' me' : '') . '">' . nl2br(e($m['noi_dung']))
           . '<time>' . e(date('d/m H:i', strtotime($m['thoi_gian_gui']))) . '</time></div>';
    }
    if (!$rows) {
        echo '<div class="empty">Chưa có tin nhắn nào. Hãy gửi lời chào đầu tiên.</div>';
    }
}

$with = $_GET['with'] ?? '';

// Trả về phần danh sách tin nhắn để làm mới định kỳ
if (isset($_GET['ajax'])) {
    if (khach_hop_le($pdo, $with)) {
        in_tin_nhan($pdo, $me, $with);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $to  = $_POST['nguoi_nhan'] ?? '';
    $txt = trim($_POST['noi_dung'] ?? '');
    if (!khach_hop_le($pdo, $to)) {
        flash('Không tìm thấy người nhận.', 'err');
        redirect('chat.php');
    }
    if ($txt === '') {
        flash('Hãy nhập nội dung tin nhắn.', 'err');
    } else {
        $pdo->prepare('INSERT INTO tin_nhan (nguoi_gui, nguoi_nhan, noi_dung) VALUES (?, ?, ?)')
            ->execute([$me, $to, mb_substr($txt, 0, 2000)]);
    }
    redirect('chat.php?with=' . urlencode($to));
}

$st = $pdo->prepare(
    "SELECT tv.ten_dang_nhap, tv.ho_ten, MAX(tn.thoi_gian_gui) AS gan_nhat
     FROM thanh_vien tv
     LEFT JOIN tin_nhan tn
       ON (tn.nguoi_gui = tv.ten_dang_nhap AND tn.nguoi_nhan = ?)
       OR (tn.nguoi_gui = ? AND tn.nguoi_nhan = tv.ten_dang_nhap)
     WHERE tv.vai_tro = 'khach_hang'
     GROUP BY tv.ten_dang_nhap, tv.ho_ten
     ORDER BY gan_nhat IS NULL, gan_nhat DESC, tv.ho_ten"
);
$st->execute([$me, $me]);
$khach = $st->fetchAll();

if ($with === '' && $khach) {
    $with = $khach[0]['ten_dang_nhap'];
}
$hopLe = $with !== '' && khach_hop_le($pdo, $with);

$title = 'Tin nhắn';
require __DIR__ . '/includes/header.php';
?>
<h1>Tin nhắn</h1>
<div class="chat">
  <div class="list" aria-label="Danh sách khách hàng">
    <?php foreach ($khach as $k): ?>
      <a href="chat.php?with=<?= urlencode($k['ten_dang_nhap']) ?>" class="<?= $with === $k['ten_dang_nhap'] ? 'on' : '' ?>">
        <?= e($k['ho_ten']) ?>
        <small><?= $k['gan_nhat'] ? e(date('d/m/Y H:i', strtotime($k['gan_nhat']))) : 'Chưa nhắn tin' ?></small>
      </a>
    <?php endforeach; ?>
    <?php if (!$khach): ?><div class="empty">Chưa có khách hàng nào.</div><?php endif; ?>
  </div>

  <div>
    <?php if ($hopLe): ?>
      <div class="msgs" id="msgs" aria-live="polite"><?php in_tin_nhan($pdo, $me, $with); ?></div>
      <form class="send" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="nguoi_nhan" value="<?= e($with) ?>">
        <input name="noi_dung" maxlength="2000" placeholder="Nhập tin nhắn" aria-label="Nội dung tin nhắn" autocomplete="off" required>
        <button class="btn">Gửi</button>
      </form>
    <?php else: ?>
      <div class="panel empty">Chọn một khách hàng ở bên trái để bắt đầu trò chuyện.</div>
    <?php endif; ?>
  </div>
</div>

<?php if ($hopLe): ?>
<script>
const box = document.getElementById('msgs');
box.scrollTop = box.scrollHeight;
async function lamMoi() {
  try {
    const r = await fetch('chat.php?ajax=1&with=<?= urlencode($with) ?>', {cache: 'no-store'});
    if (!r.ok) return;
    const html = await r.text();
    if (html !== box.innerHTML) {
      const cuoi = box.scrollTop + box.clientHeight >= box.scrollHeight - 40;
      box.innerHTML = html;
      if (cuoi) box.scrollTop = box.scrollHeight;
    }
  } catch (e) {}
}
setInterval(lamMoi, 4000);
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
