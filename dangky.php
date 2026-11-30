<?php
require 'app.php'; require 'includes/account_validation.php';
if (currentUser()) redirect('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    try {
        $login = input('TenDangNhap');
        $email = input('Email');
        $password = is_string($_POST['MatKhau'] ?? null) ? $_POST['MatKhau'] : '';
        $xacnhan = is_string($_POST['XacNhan'] ?? null) ? $_POST['XacNhan'] : '';
        if ($password !== $xacnhan) throw new RuntimeException('Hai mật khẩu không khớp.');
        validateAccount($login, $email, $password);
        query('INSERT INTO taikhoan (TenDangNhap,Email,MatKhau,VaiTro) VALUES (?,?,?,?)',
            [$login, $email, accountPasswordHash($password), 'KhachHang']);
        flash('Đăng ký thành công. Bạn có thể đăng nhập.');
        redirect('dangnhap.php');
    } catch (Throwable $e) { $error = errorMessage($e); }
}
require APP_ROOT . '/views/auth/register.php';
