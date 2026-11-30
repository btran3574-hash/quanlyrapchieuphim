<?php
function refreshSessionVersion($version) {
    if (isset($_SESSION['uid']) && ($_SESSION['auth_version']??'initial')!==$version) {
        unset($_SESSION['uid']);
        session_regenerate_id(true);
        $_SESSION['csrf']=bin2hex(random_bytes(32));
        flash('Dữ liệu đã được khôi phục. Vui lòng đăng nhập lại.');
    }
    $_SESSION['auth_version']=$version;
}
function currentUser() {
    static $loaded = false, $user = null;
    if (!$loaded) {
        $loaded = true;
        if (isset($_SESSION['uid'])) {
            $user = query('SELECT * FROM taikhoan WHERE MaTaiKhoan=? AND TrangThai=?', [$_SESSION['uid'], 'HoatDong'])->fetch() ?: null;
            if (!$user) unset($_SESSION['uid']);
        }
    }
    return $user;
}
function requireLogin($roles = []) {
    $user = currentUser();
    if (!$user) redirect('dangnhap.php');
    if ($roles && !in_array($user['VaiTro'], $roles, true)) {
        http_response_code(403);
        publicHead('Không có quyền truy cập');
        echo '<section class="card"><h1>Không có quyền truy cập</h1><p>Tài khoản của bạn không được sử dụng chức năng này.</p><a href="index.php">Về trang chủ</a></section>';
        publicFoot(); exit;
    }
    return $user;
}
function isStaff() { $u = currentUser(); return $u && in_array($u['VaiTro'], ['NhanVien', 'QuanTriVien'], true); }
