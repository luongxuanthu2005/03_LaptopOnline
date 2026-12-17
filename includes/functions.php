<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

function money($n): string { return number_format((float) $n, 0, ',', '.') . ' ₫'; }

function redirect(string $url): void { header('Location: ' . $url); exit; }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }

function csrf_check(): void
{
    $submitted = $_POST['csrf'] ?? '';
    if (!is_string($submitted) || !hash_equals($_SESSION['csrf'] ?? '', $submitted)) {
        http_response_code(419);
        exit('Phiên làm việc không hợp lệ. Hãy tải lại trang và thử lại.');
    }
}

// flash('nội dung', 'ok'|'err') để đặt thông báo; flash() để lấy và xóa
function flash(?string $msg = null, string $type = 'ok')
{
    if ($msg !== null) {
        $_SESSION['flash'] = [$type, $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function is_admin(): bool { return ($_SESSION['user']['vai_tro'] ?? '') === 'quan_tri'; }

function require_admin(): void
{
    if (!is_admin()) {
        redirect('login.php');
    }
}

function admin_name(): string { return $_SESSION['user']['ten_dang_nhap'] ?? ''; }

// Chuyển lỗi CSDL thành thông báo cho người dùng.
// Lỗi nghiệp vụ từ SIGNAL (SQLSTATE 45000) được hiển thị nguyên văn.
function db_error(PDOException $ex, array $byCode = []): string
{
    $state = $ex->errorInfo[0] ?? '';
    $code  = $ex->errorInfo[1] ?? 0;
    if ($state === '45000') {
        return $ex->errorInfo[2];
    }
    if (isset($byCode[$code])) {
        return $byCode[$code];
    }
    error_log($ex->getMessage());
    return 'Thao tác không thành công. Vui lòng thử lại.';
}

// Tải ảnh lên: kiểm tra dung lượng, kiểm tra MIME thật, đổi tên ngẫu nhiên
function upload_image(string $field, ?string $old = null): ?string
{
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return $old;
    }
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Tải ảnh lên thất bại.');
    }
    if ($_FILES[$field]['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Ảnh không được vượt quá 2MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null) {
        throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG hoặc WebP.');
    }
    $dir  = __DIR__ . '/../assets/images/';
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $dir . $name)) {
        throw new RuntimeException('Không lưu được ảnh.');
    }
    if ($old && is_file($dir . basename($old))) {
        @unlink($dir . basename($old));
    }
    return $name;
}
