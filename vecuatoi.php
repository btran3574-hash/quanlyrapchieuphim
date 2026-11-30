<?php
require __DIR__ . '/app.php';
require_once __DIR__ . '/services/ticket_service.php';
$user = requireLogin();
expireReservations();
$movieBrowseUrl = $user['VaiTro'] === 'QuanTriVien' ? 'index.php?view=live#phim' : 'index.php#phim';
$error = '';
$tabs = ['all'=>'Tất cả', 'upcoming'=>'Sắp chiếu', 'pending'=>'Chờ thanh toán', 'ended'=>'Đã kết thúc'];
$tab = input('tab', $_GET);
if (!isset($tabs[$tab])) $tab = 'all';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    try {
        if (input('action') !== 'cancel') throw new RuntimeException('Thao tác không hợp lệ.');
        changeTicket($user, positiveInt(input('id')), 'cancel', '', '', true);
        flash('Đã hủy vé chưa thanh toán và giải phóng ghế.');
        redirect('vecuatoi.php?tab=' . $tab);
    } catch (Throwable $e) { $error = errorMessage($e); }
}
$bucket = "CASE WHEN s.TrangThai='DaHuy' OR s.ThoiGianKetThuc<=NOW() THEN 'ended' WHEN v.TrangThai='ChoThanhToan' THEN 'pending' ELSE 'upcoming' END";
$counts = array_fill_keys(array_keys($tabs), 0);
foreach (query("SELECT $bucket AS Nhom,COUNT(*) AS SoVe FROM ve v JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu WHERE v.MaKhachHang=? GROUP BY Nhom", [$user['MaTaiKhoan']])->fetchAll() as $group) {
    $counts[$group['Nhom']] = (int)$group['SoVe'];
    $counts['all'] += (int)$group['SoVe'];
}
$perPage = 12;
$pages = max(1, (int)ceil($counts[$tab] / $perPage));
$page = filter_var(input('page', $_GET), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
$page = min($pages, $page === false ? 1 : $page);
$offset = ($page - 1) * $perPage;
$filter = 'v.MaKhachHang=?'; $params = [$user['MaTaiKhoan']];
if ($tab !== 'all') { $filter .= " AND ($bucket)=?"; $params[] = $tab; }
$tickets = query("SELECT v.*,(SELECT TongTien FROM donhang d WHERE d.MaVe=v.MaVe) AS TongDon,s.MaPhim,EXISTS(SELECT 1 FROM thanhtoan t WHERE t.MaVe=v.MaVe AND t.TrangThai='ThanhCong') AS ThanhToanThanhCong,p.TenPhim,p.AnhPoster,p.TrangThai AS TrangThaiPhim,r.TenPhong,r.TrangThai AS TrangThaiPhong,g.HangGhe,g.SoGhe,g.TrangThai AS TrangThaiGhe,s.ThoiGianBatDau,s.ThoiGianKetThuc,s.TrangThai AS TrangThaiSuat FROM ve v JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu JOIN phim p ON p.MaPhim=s.MaPhim JOIN phongchieu r ON r.MaPhong=s.MaPhong JOIN ghe g ON g.MaGhe=v.MaGhe WHERE $filter ORDER BY v.ThoiGianDat DESC,v.MaVe DESC LIMIT $perPage OFFSET $offset", $params)->fetchAll();
$ownReviews = query('SELECT MaPhim,Diem FROM danhgia WHERE MaTaiKhoan=?', [$user['MaTaiKhoan']])->fetchAll(PDO::FETCH_KEY_PAIR);
publicHead('Vé của tôi');
require APP_ROOT . '/views/public/my_tickets.php';
