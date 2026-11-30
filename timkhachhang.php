<?php
require __DIR__ . '/app.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$user = currentUser();
if (!$user || !in_array($user['VaiTro'], ['NhanVien','QuanTriVien'], true)) {
    http_response_code($user ? 403 : 401);
    echo json_encode(['error'=>'Bạn không có quyền tìm tài khoản khách hàng.'], JSON_UNESCAPED_UNICODE);
    exit;
}
$q = input('q', $_GET);
if (mb_strlen($q) < 2 || mb_strlen($q) > 100) { echo json_encode(['customers'=>[]]); exit; }
$pattern = '%' . strtr($q, ['!'=>'!!','%'=>'!%','_'=>'!_']) . '%';
$customers = query("SELECT MaTaiKhoan,TenDangNhap,Email FROM taikhoan WHERE VaiTro='KhachHang' AND TrangThai='HoatDong' AND (TenDangNhap LIKE ? ESCAPE '!' OR Email LIKE ? ESCAPE '!') ORDER BY TenDangNhap,MaTaiKhoan LIMIT 10", [$pattern,$pattern])->fetchAll();
echo json_encode(['customers'=>$customers], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
