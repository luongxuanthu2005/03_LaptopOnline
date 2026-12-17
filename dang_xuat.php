<?php
require_once __DIR__ . '/includes/functions.php';
unset($_SESSION['user']);
session_regenerate_id(true);
flash('Bạn đã đăng xuất.');
redirect('index.php');
