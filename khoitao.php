<?php
require 'app.php'; require 'includes/account_validation.php';
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)) { http_response_code(403); exit('Chỉ khởi tạo trên máy chủ localhost.'); }
$error = '';
if (query("SELECT COUNT(*) FROM taikhoan WHERE VaiTro='QuanTriVien'")->fetchColumn()) { http_response_code(403); exit('Đã có quản trị viên. Hãy đăng nhập để quản lý tài khoản.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $locked = false;
    try {
        $locked = (bool) query("SELECT GET_LOCK('quanlyrapphim_init_admin',5)")->fetchColumn();
        if (!$locked) throw new RuntimeException('Đang có yêu cầu khởi tạo khác.');
        if (query("SELECT COUNT(*) FROM taikhoan WHERE VaiTro='QuanTriVien'")->fetchColumn()) throw new RuntimeException('Đã có quản trị viên.');
        $login = input('TenDangNhap');
        $password = is_string($_POST['MatKhau'] ?? null) ? $_POST['MatKhau'] : '';
        $xacnhan = is_string($_POST['XacNhan'] ?? null) ? $_POST['XacNhan'] : '';
        validateAccount($login, input('Email'), $password);
        if ($password !== $xacnhan) throw new RuntimeException('Hai mật khẩu không khớp.');
        if ($login === '') throw new RuntimeException('Vui lòng nhập tên đăng nhập.');
        query('INSERT INTO taikhoan (TenDangNhap,Email,MatKhau,VaiTro) VALUES (?,?,?,?)', [$login, input('Email'), accountPasswordHash($password), 'QuanTriVien']);
        flash('Đã tạo quản trị viên. Hãy đăng nhập.');
    } catch (Throwable $e) { $error = errorMessage($e); }
    finally { if ($locked) query("SELECT RELEASE_LOCK('quanlyrapphim_init_admin')"); }
    if ($error === '') redirect('dangnhap.php');
}
require APP_ROOT . '/views/auth/setup.php';
