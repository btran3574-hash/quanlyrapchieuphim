<?php
require 'app.php'; require 'services/ticket_service.php';
$user=requireLogin();
$error = '';
$showId=input('suat',$_GET);
if (ctype_digit($showId)) expireReservations((int)$showId);
if($_SERVER['REQUEST_METHOD']==='POST') {
    checkCsrf();
    try {
        $id=bookTicket($user,positiveInt($showId),positiveInt(input('MaGhe')),input('MaKhachHang'),input('LoaiKhachHang'),input('TenNguoiMua'),input('SoDienThoaiNguoiMua'));
        flash('Đã giữ ghế tối đa '.appConfig('reservation_minutes').' phút. Vui lòng thanh toán trước khi hết thời hạn.');
        redirect('chitietve.php?id='.$id);
    }catch(Throwable $e){$error=errorMessage($e);}
}
$showSql="SELECT s.*,
    (SELECT GROUP_CONCAT(t.TenTheLoai SEPARATOR ', ') FROM phim_theloai pt JOIN theloai t ON t.MaTheLoai=pt.MaTheLoai WHERE pt.MaPhim=p.MaPhim) AS TheLoai,
    p.TenPhim,p.TrangThai AS TrangThaiPhim,p.MoTa,p.ThoiLuong,p.AnhPoster,r.TenPhong,r.TrangThai AS TrangThaiPhong
    FROM suatchieu s JOIN phim p ON p.MaPhim=s.MaPhim JOIN phongchieu r ON r.MaPhong=s.MaPhong WHERE s.MaSuatChieu=?";
$show=query($showSql,[$showId])->fetch();
if(!$show){http_response_code(404);publicHead('Không tìm thấy suất chiếu');echo '<section class="card"><h1>Không tìm thấy suất chiếu</h1><a href="index.php">Về lịch chiếu</a></section>';publicFoot();exit;}
$seats=query('SELECT g.*,v.MaVe FROM ghe g LEFT JOIN ve v ON v.MaGhe=g.MaGhe AND v.MaSuatChieu=? WHERE g.MaPhong=? ORDER BY g.HangGhe,g.SoGhe',[$showId,$show['MaPhong']])->fetchAll();
$open=$show['TrangThai']==='MoBan' && $show['ThoiGianBatDau']>date('Y-m-d H:i:s') && $show['TrangThaiPhong']=='HoatDong' && $show['TrangThaiPhim']!=='NgungChieu';
$rows = [];
foreach($seats as $s) { $rows[$s['HangGhe']][] = $s; }
$buyerType = input('LoaiKhachHang');
$selectedCustomer = null;
if (isStaff() && $buyerType === 'account' && ctype_digit(input('MaKhachHang'))) {
    $selectedCustomer = query("SELECT MaTaiKhoan,TenDangNhap,Email FROM taikhoan WHERE MaTaiKhoan=? AND VaiTro='KhachHang' AND TrangThai='HoatDong'", [input('MaKhachHang')])->fetch() ?: null;
}

publicHead('Đặt vé · ' . $show['TenPhim']);
require APP_ROOT . '/views/public/booking.php';
