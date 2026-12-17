<?php
require_once __DIR__ . '/includes/auth.php';
if (is_customer()) {
    redirect('index.php');
}
if (is_admin()) {
    redirect('admin/index.php');
}

$error = '';
$requestedNext = $_GET['next'] ?? $_POST['next'] ?? null;
$next = is_string($requestedNext) ? safe_next($requestedNext) : 'index.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = is_string($_POST['ten_dang_nhap'] ?? null) ? trim($_POST['ten_dang_nhap']) : '';
    $password = is_string($_POST['mat_khau'] ?? null) ? $_POST['mat_khau'] : '';
    $st = db()->prepare(
        "SELECT ten_dang_nhap, mat_khau, ho_ten, vai_tro FROM thanh_vien
         WHERE ten_dang_nhap = ? AND vai_tro = 'khach_hang'"
    );
    $st->execute([$username]);
    $row = $st->fetch();
    if ($row && password_verify($password, $row['mat_khau'])) {
        login_customer($row);
        $postNext = $_POST['next'] ?? null;
        redirect(is_string($postNext) ? safe_next($postNext) : 'index.php');
    }
    $error = 'Tên đăng nhập hoặc mật khẩu chưa chính xác.';
}
require __DIR__ . '/includes/store.php';
store_header('Đăng nhập');
?>
<section class="auth-page">
  <div class="auth-aside"><span class="eyebrow">Chào mừng trở lại</span><h1>Tiếp tục hành trình công nghệ của bạn.</h1><p>Đăng nhập để quản lý đơn hàng, lưu lựa chọn và nhận hỗ trợ nhanh chóng.</p><div class="auth-aside-art"><img src="assets/images/laptop-placeholder.svg" alt=""></div></div>
  <form class="auth-card" method="post">
    <span class="eyebrow">Tài khoản Laptop Shop</span><h2>Đăng nhập</h2><p class="form-intro">Nhập thông tin tài khoản của bạn.</p>
    <?php if ($error): ?><div class="notice err" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
    <label for="username">Tên đăng nhập</label><input id="username" name="ten_dang_nhap" autocomplete="username" required value="<?= e($_POST['ten_dang_nhap'] ?? '') ?>">
    <label for="password">Mật khẩu</label><input id="password" name="mat_khau" type="password" autocomplete="current-password" required>
    <button class="button button-primary button-wide">Đăng nhập <span aria-hidden="true">→</span></button>
    <p class="form-switch">Chưa có tài khoản? <a href="dang_ky.php">Tạo tài khoản mới</a></p>
  </form>
</section>
<?php store_footer(); ?>
