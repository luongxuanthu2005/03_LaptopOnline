<?php
// Hàm xác thực dành cho khách hàng (phía người dùng).
// Dùng chung session với trang admin; vai trò phân biệt bằng $_SESSION['user']['vai_tro'].
require_once __DIR__ . '/functions.php';

function current_user(): ?array
{
    $u = $_SESSION['user'] ?? null;
    return ($u && ($u['vai_tro'] ?? '') === 'khach_hang') ? $u : null;
}

function is_customer(): bool { return current_user() !== null; }

// Chỉ cho phép chuyển hướng tới file .php trong cùng thư mục (chống open redirect)
function safe_next(?string $next, string $default = 'index.php'): string
{
    if ($next !== null && preg_match('/^[A-Za-z0-9_\-]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$/', $next)) {
        return $next;
    }
    return $default;
}

// Gọi ở đầu các trang cần đăng nhập (giỏ hàng, đặt hàng, chat...)
function require_login(): void
{
    if (!is_customer()) {
        $here = basename($_SERVER['SCRIPT_NAME']);
        if (!empty($_SERVER['QUERY_STRING'])) {
            $here .= '?' . $_SERVER['QUERY_STRING'];
        }
        flash('Hãy đăng nhập để tiếp tục.', 'err');
        redirect('dang_nhap.php?next=' . urlencode($here));
    }
}

function login_customer(array $row): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'ten_dang_nhap' => $row['ten_dang_nhap'],
        'ho_ten'        => $row['ho_ten'],
        'vai_tro'       => $row['vai_tro'],
    ];
}
