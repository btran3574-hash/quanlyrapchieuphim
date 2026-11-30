<?php
require 'app.php'; require 'includes/account_validation.php';
if (currentUser()) redirect('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $login = input('TenDangNhap');
    $user = query('SELECT * FROM taikhoan WHERE TenDangNhap=?', [$login])->fetch();
    $password = isset($_POST['MatKhau']) && is_string($_POST['MatKhau']) ? $_POST['MatKhau'] : '';
    if ($user && $user['TrangThai'] === 'HoatDong' && verifyAccountPassword($password, $user['MatKhau'])) {
        if (password_get_info($user['MatKhau'])['algo'] === null || password_needs_rehash($user['MatKhau'], PASSWORD_DEFAULT)) {
            query('UPDATE taikhoan SET MatKhau=? WHERE MaTaiKhoan=? AND MatKhau=?', [accountPasswordHash($password),$user['MaTaiKhoan'],$user['MatKhau']]);
        }
        session_regenerate_id(true);
        $_SESSION['uid'] = $user['MaTaiKhoan'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        flash('Đăng nhập thành công.');
        redirect(match($user['VaiTro']) { 'QuanTriVien'=>'dashboard.php', 'NhanVien'=>'ve.php', default=>'index.php' });
    }
    $error = 'Tên đăng nhập hoặc mật khẩu không đúng, hoặc tài khoản đã bị khóa.';
}
require APP_ROOT . '/views/auth/login.php';
