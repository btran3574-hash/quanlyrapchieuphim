<?php
require 'app.php';
require_once __DIR__ . '/includes/account_validation.php';
$user = requireLogin();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    try {
        $password = is_string($_POST['MatKhauMoi'] ?? null) ? $_POST['MatKhauMoi'] : '';
        $old = is_string($_POST['MatKhauCu'] ?? null) ? $_POST['MatKhauCu'] : '';
        if (!verifyAccountPassword($old, $user['MatKhau'])) throw new RuntimeException('Mật khẩu hiện tại không đúng.');
        if ($password !== ($_POST['XacNhan'] ?? '')) throw new RuntimeException('Mật khẩu mới không khớp.');
        validateAccount($user['TenDangNhap'], input('Email'), $password, false);
        $newHash = $password !== '' ? accountPasswordHash($password) : (password_get_info($user['MatKhau'])['algo'] === null ? accountPasswordHash($old) : $user['MatKhau']);
        $updated = query('UPDATE taikhoan SET Email=?, MatKhau=? WHERE MaTaiKhoan=? AND MatKhau=?',
            [input('Email'), $newHash, $user['MaTaiKhoan'], $user['MatKhau']]);
        if ($updated->rowCount() === 0 && ($newHash !== $user['MatKhau'] || input('Email') !== $user['Email'])) throw new RuntimeException('Tài khoản vừa được thay đổi ở phiên khác. Vui lòng tải lại trang.');
        session_regenerate_id(true); flash('Đã cập nhật thông tin cá nhân.'); redirect('canhan.php');
    } catch (Throwable $e) { $error = errorMessage($e); }
}

publicHead('Hồ sơ của bạn');
require APP_ROOT . '/views/public/profile.php';
