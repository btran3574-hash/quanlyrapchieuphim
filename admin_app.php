<?php
require __DIR__ . '/app.php';
$adminUser = requireLogin(['QuanTriVien','NhanVien']);
$isAdmin = $adminUser['VaiTro'] === 'QuanTriVien';
$currentPage = basename($_SERVER['SCRIPT_NAME'], '.php');
if (!$isAdmin && !in_array($currentPage,['ve','suatchieu','kiemve'],true)) requireLogin(['QuanTriVien']);

$ADMIN_CFG = [
    'dashboard' => ['icon' => '📊', 'title' => 'Dashboard', 'items' => ['dashboard']],
    'catalog'   => ['icon' => '📋', 'title' => 'Thiết lập danh mục', 'items' => ['theloai','phim','phong','ghe','sanpham','admin_tintuc']],
    'operations'=> ['icon' => '🎬', 'title' => 'Vận hành', 'items' => ['suatchieu','ve','kiemve','khuyenmai']],
    'settings'  => ['icon' => '⚙️', 'title' => 'Cài đặt', 'items' => ['taikhoan','giaodien','dulieu','nhatky']],
];
$adminPages = [
    'admin_tintuc' => ['icon' => '📰', 'label' => 'Tin tức'],
    'dulieu'=>['icon'=>'💾','label'=>'Sao lưu & khôi phục'],
    'nhatky'=>['icon'=>'📋','label'=>'Nhật ký thao tác'],
    'sanpham' => ['icon' => '🍿', 'label' => 'Bỏng nước & combo'],
    'khuyenmai' => ['icon' => '🎟️', 'label' => 'Mã giảm giá'],
    'kiemve' => ['icon' => '📲', 'label' => 'Kiểm vé vào rạp'],
    'giaodien'  => ['icon' => '🎨', 'label' => 'Giao diện website'],
    'dashboard' => ['icon' => '📊', 'label' => 'Dashboard'],
    'phim'      => ['icon' => '🎥', 'label' => 'Phim'],
    'theloai'   => ['icon' => '🏷️', 'label' => 'Thể loại'],
    'suatchieu' => ['icon' => '🕐', 'label' => 'Suất chiếu'],
    'phong'     => ['icon' => '🚪', 'label' => 'Phòng chiếu'],
    'ghe'       => ['icon' => '💺', 'label' => 'Sơ đồ ghế'],
    'taikhoan'  => ['icon' => '🔑', 'label' => 'Tài khoản & phân quyền'],
    've'        => ['icon' => '🎫', 'label' => 'Vé & thanh toán'],
];
if (!$isAdmin) $ADMIN_CFG = ['operations'=>['icon'=>'🎫','title'=>'Nghiệp vụ nhân viên','items'=>['suatchieu','ve','kiemve']]];

require_once APP_ROOT . '/views/layouts/admin.php';
