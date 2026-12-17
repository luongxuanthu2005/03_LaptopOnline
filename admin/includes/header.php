<?php
require_once __DIR__ . '/../../includes/functions.php';
require_admin();
$pending = (int) db()->query("SELECT COUNT(*) FROM gio_hang WHERE trang_thai = 'cho_duyet'")->fetchColumn();
$nav = [
    'index.php'      => 'Tổng quan',
    'gio_hang.php'   => 'Duyệt giỏ hàng',
    'laptop.php'     => 'Laptop',
    'loai.php'       => 'Loại laptop',
    'nhap_kho.php'   => 'Nhập kho',
    'thanh_vien.php' => 'Thành viên',
    'thong_ke.php'   => 'Thống kê',
    'chat.php'       => 'Tin nhắn',
];
$current = basename($_SERVER['SCRIPT_NAME']);
$flash = flash();
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Quản trị') ?> · Laptop Shop</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600&display=swap">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="app">
  <nav class="side" aria-label="Menu quản trị">
    <div class="brand">Laptop Shop<small>Trang quản trị</small></div>
    <?php foreach ($nav as $file => $label): ?>
      <a href="<?= $file ?>" class="<?= $current === $file ? 'on' : '' ?>">
        <?= e($label) ?>
        <?php if ($file === 'gio_hang.php' && $pending > 0): ?><span class="badge"><?= $pending ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
    <div class="user">
      Đăng nhập: <strong><?= e(admin_name()) ?></strong><br>
      <a href="logout.php" style="padding:6px 0">Đăng xuất</a>
    </div>
  </nav>
  <main class="main">
    <?php if ($flash): ?><div class="msg <?= e($flash[0]) ?>" role="status"><?= e($flash[1]) ?></div><?php endif; ?>
