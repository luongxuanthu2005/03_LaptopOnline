<?php
require_once __DIR__ . '/../includes/functions.php';

if (is_admin()) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $user = trim($_POST['ten_dang_nhap'] ?? '');
    $pass = $_POST['mat_khau'] ?? '';

    $st = db()->prepare("SELECT ten_dang_nhap, mat_khau, ho_ten, vai_tro
                         FROM thanh_vien WHERE ten_dang_nhap = ? AND vai_tro = 'quan_tri'");
    $st->execute([$user]);
    $row = $st->fetch();

    if ($row && password_verify($pass, $row['mat_khau'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'ten_dang_nhap' => $row['ten_dang_nhap'],
            'ho_ten'        => $row['ho_ten'],
            'vai_tro'       => $row['vai_tro'],
        ];
        redirect('index.php');
    }
    $error = 'Tên đăng nhập hoặc mật khẩu không đúng, hoặc tài khoản không có quyền quản trị.';
}
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đăng nhập quản trị · Laptop Shop</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600&display=swap">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="login">
  <form class="panel" method="post" autocomplete="off">
    <h1>Đăng nhập quản trị</h1>
    <p>Dành cho quản trị viên Laptop Shop.</p>
    <?php if ($error): ?><div class="msg err" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <div class="row">
      <label for="u">Tên đăng nhập</label>
      <input id="u" name="ten_dang_nhap" required autofocus value="<?= e($_POST['ten_dang_nhap'] ?? '') ?>">
    </div>
    <div class="row">
      <label for="p">Mật khẩu</label>
      <input id="p" name="mat_khau" type="password" required>
    </div>
    <button class="btn" style="width:100%">Đăng nhập</button>
  </form>
</div>
</body>
</html>
