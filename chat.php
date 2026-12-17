<?php
require_once __DIR__ . '/includes/store.php';
require_login();
$user = current_user();
$pdo = db();
$admin = $pdo->query("SELECT ten_dang_nhap, ho_ten FROM thanh_vien WHERE vai_tro = 'quan_tri' ORDER BY ten_dang_nhap LIMIT 1")->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $text = is_string($_POST['noi_dung'] ?? null) ? trim($_POST['noi_dung']) : '';
    if (!$admin) {
        flash('Hiện chưa có nhân viên hỗ trợ khả dụng.', 'err');
    } elseif ($text === '') {
        flash('Hãy nhập nội dung tin nhắn.', 'err');
    } else {
        $st = $pdo->prepare('INSERT INTO tin_nhan (nguoi_gui, nguoi_nhan, noi_dung) VALUES (?, ?, ?)');
        $st->execute([$user['ten_dang_nhap'], $admin['ten_dang_nhap'], mb_substr($text, 0, 2000)]);
        flash('Đã gửi tin nhắn cho cửa hàng.');
    }
    redirect('chat.php');
}

$messages = [];
if ($admin) {
    $st = $pdo->prepare(
        'SELECT nguoi_gui, noi_dung, thoi_gian_gui FROM tin_nhan
         WHERE (nguoi_gui = ? AND nguoi_nhan = ?) OR (nguoi_gui = ? AND nguoi_nhan = ?)
         ORDER BY ma_tin_nhan DESC LIMIT 200'
    );
    $st->execute([$user['ten_dang_nhap'], $admin['ten_dang_nhap'], $admin['ten_dang_nhap'], $user['ten_dang_nhap']]);
    $messages = array_reverse($st->fetchAll());
}
store_header('Trò chuyện hỗ trợ');
?>
<section class="section support-page">
  <div class="section-heading"><div><span class="eyebrow">Chúng tôi luôn sẵn sàng</span><h1>Trò chuyện với cửa hàng</h1></div></div>
  <div class="support-card">
    <div class="support-heading"><span class="support-avatar">L</span><div><strong><?= e($admin['ho_ten'] ?? 'Đội ngũ hỗ trợ') ?></strong><small><span class="online-dot"></span> Laptop Shop · Hỗ trợ khách hàng</small></div></div>
    <?php if (!$admin): ?><div class="empty-state"><h2>Chưa có nhân viên hỗ trợ</h2><p>Bạn có thể thử lại sau.</p></div><?php else: ?>
    <div class="support-messages" aria-live="polite">
      <?php if (!$messages): ?><p class="chat-welcome">Xin chào <?= e($user['ho_ten']) ?>! Hãy gửi câu hỏi về sản phẩm hoặc đơn hàng của bạn.</p><?php endif; ?>
      <?php foreach ($messages as $message): $mine = $message['nguoi_gui'] === $user['ten_dang_nhap']; ?>
      <div class="chat-message <?= $mine ? 'mine' : '' ?>"><p><?= nl2br(e($message['noi_dung'])) ?></p><time><?= e(date('d/m H:i', strtotime($message['thoi_gian_gui']))) ?></time></div>
      <?php endforeach; ?>
    </div>
    <form class="support-compose" method="post"><?= csrf_field() ?><label class="sr-only" for="message">Tin nhắn</label><textarea id="message" name="noi_dung" maxlength="2000" rows="2" placeholder="Viết tin nhắn cho cửa hàng..." required></textarea><button class="button button-primary">Gửi <span aria-hidden="true">↑</span></button></form>
    <?php endif; ?>
  </div>
</section>
<?php store_footer(); ?>
