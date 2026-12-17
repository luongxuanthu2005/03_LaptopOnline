<?php
require_once __DIR__ . '/includes/auth.php';
if (is_customer()) {
    redirect('index.php');
}
if (is_admin()) {
    redirect('admin/index.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = is_string($_POST['ten_dang_nhap'] ?? null) ? trim($_POST['ten_dang_nhap']) : '';
    $name = is_string($_POST['ho_ten'] ?? null) ? trim($_POST['ho_ten']) : '';
    $phone = is_string($_POST['so_dien_thoai'] ?? null) ? trim($_POST['so_dien_thoai']) : '';
    $password = is_string($_POST['mat_khau'] ?? null) ? $_POST['mat_khau'] : '';
    $confirm = is_string($_POST['xac_nhan_mat_khau'] ?? null) ? $_POST['xac_nhan_mat_khau'] : '';

    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
        $errors[] = 'Tên đăng nhập cần từ 3–50 ký tự, chỉ gồm chữ, số, dấu chấm, gạch ngang hoặc gạch dưới.';
    }
    if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
        $errors[] = 'Họ tên là bắt buộc và không vượt quá 100 ký tự.';
    }
    if ($phone !== '' && !preg_match('/^[0-9+(). -]{7,15}$/', $phone)) {
        $errors[] = 'Số điện thoại chưa đúng định dạng.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Mật khẩu cần có ít nhất 8 ký tự.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Mật khẩu xác nhận chưa khớp.';
    }
    if (!$errors) {
        try {
            $st = db()->prepare(
                "INSERT INTO thanh_vien (ten_dang_nhap, mat_khau, ho_ten, so_dien_thoai, vai_tro)
                 VALUES (?, ?, ?, ?, 'khach_hang')"
            );
            $st->execute([$username, password_hash($password, PASSWORD_DEFAULT), $name, $phone ?: null]);
            login_customer([
                'ten_dang_nhap' => $username,
                'ho_ten' => $name,
                'vai_tro' => 'khach_hang',
            ]);
            flash('Tài khoản đã được tạo. Chào mừng bạn đến với Laptop Shop.');
            redirect('index.php');
        } catch (PDOException $ex) {
            if (($ex->errorInfo[1] ?? 0) === 1062) {
                $errors[] = 'Tên đăng nhập này đã được sử dụng.';
            } else {
                error_log($ex->getMessage());
                $errors[] = 'Chưa thể tạo tài khoản. Vui lòng thử lại sau.';
            }
        }
    }
}
require __DIR__ . '/includes/store.php';
store_header('Tạo tài khoản');
?>
<section class="auth-page">
  <div class="auth-aside"><span class="eyebrow">Bắt đầu thật dễ dàng</span><h1>Tạo tài khoản, khám phá thế giới laptop phù hợp.</h1><p>Lưu lại sản phẩm yêu thích, theo dõi đơn hàng và trò chuyện cùng cửa hàng.</p><div class="auth-aside-art"><img src="assets/images/laptop-placeholder.svg" alt=""></div></div>
  <form class="auth-card" method="post">
    <span class="eyebrow">Tài khoản Laptop Shop</span><h2>Tạo tài khoản</h2><p class="form-intro">Thông tin cơ bản để bắt đầu mua sắm.</p>
    <?php if ($errors): ?><div class="notice err" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?= csrf_field() ?>
    <label for="full-name">Họ và tên</label><input id="full-name" name="ho_ten" maxlength="100" autocomplete="name" required value="<?= e($_POST['ho_ten'] ?? '') ?>">
    <label for="reg-username">Tên đăng nhập</label><input id="reg-username" name="ten_dang_nhap" minlength="3" maxlength="50" autocomplete="username" required value="<?= e($_POST['ten_dang_nhap'] ?? '') ?>">
    <label for="phone">Số điện thoại <span class="optional">(không bắt buộc)</span></label><input id="phone" name="so_dien_thoai" maxlength="15" autocomplete="tel" value="<?= e($_POST['so_dien_thoai'] ?? '') ?>">
    <div class="form-two"><div><label for="reg-password">Mật khẩu</label><input id="reg-password" name="mat_khau" type="password" minlength="8" autocomplete="new-password" required></div><div><label for="confirm-password">Nhập lại mật khẩu</label><input id="confirm-password" name="xac_nhan_mat_khau" type="password" minlength="8" autocomplete="new-password" required></div></div>
    <button class="button button-primary button-wide">Tạo tài khoản <span aria-hidden="true">→</span></button>
    <p class="form-switch">Đã có tài khoản? <a href="dang_nhap.php">Đăng nhập</a></p>
  </form>
</section>
<?php store_footer(); ?>
