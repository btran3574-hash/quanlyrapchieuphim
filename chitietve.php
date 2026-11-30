<?php
require 'app.php'; require 'services/ticket_service.php'; $user=requireLogin(); $error=''; $id=input('id',$_GET);
$ticketListUrl = $user['VaiTro'] === 'KhachHang' ? 'vecuatoi.php' : 've.php';
require_once __DIR__ . '/services/review_service.php';
expireReservations();
if($_SERVER['REQUEST_METHOD']==='POST'){
    checkCsrf();
    try{
        $personalTicket = changeTicket($user,positiveInt($id),input('action'),input('PhuongThuc'),input('KetQua'),false,$_POST['SoLuong']??[],input('MaGiamGia'));
        if (in_array(input('action'),['order','deliver'],true)) {
            flash(input('action')==='order'?'Đã cập nhật đơn hàng. Vui lòng kiểm tra tổng tiền trước khi thanh toán.':'Đã xác nhận giao bỏng nước.');
            redirect('chitietve.php?id='.(int)$id);
        }
        if(input('action')==='cancel'){flash('Đã hủy vé chưa thanh toán.');redirect($personalTicket ? 'vecuatoi.php' : $ticketListUrl);}
        flash(input('action')==='checkin'?'Đã soát vé.':(input('KetQua')==='ThanhCong'?'Thanh toán thành công.':'Thanh toán thất bại.'));
        redirect('chitietve.php?id='.(int)$id);
    }catch(Throwable $e){$error=errorMessage($e);}
}
$sql='SELECT v.*,s.MaPhim,p.TenPhim,r.TenPhong,g.HangGhe,g.SoGhe,s.ThoiGianBatDau,s.ThoiGianKetThuc,k.TenDangNhap AS KhachHang,n.TenDangNhap AS NhanVien FROM ve v JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu JOIN phim p ON p.MaPhim=s.MaPhim JOIN phongchieu r ON r.MaPhong=s.MaPhong JOIN ghe g ON g.MaGhe=v.MaGhe LEFT JOIN taikhoan k ON k.MaTaiKhoan=v.MaKhachHang LEFT JOIN taikhoan n ON n.MaTaiKhoan=v.MaNhanVien WHERE v.MaVe=?';
$params=[$id];if(!isStaff()){$sql.=' AND v.MaKhachHang=?';$params[]=$user['MaTaiKhoan'];}
$ticket=query($sql,$params)->fetch();
if ($ticket && $ticket['MaKhachHang'] == $user['MaTaiKhoan']) $ticketListUrl = 'vecuatoi.php';
if(!$ticket){http_response_code(404);publicHead('Không tìm thấy vé');echo '<section class="card"><h1>Vé không còn tồn tại hoặc đã hết thời gian giữ ghế</h1><a href="' . h($ticketListUrl) . '">Về danh sách vé</a></section>';publicFoot();exit;}
$payment=query('SELECT * FROM thanhtoan WHERE MaVe=?',[$id])->fetch();
$order=orderForTicket($ticket);
$orderLines=orderItems($id);
$products=$ticket['TrangThai']==='ChoThanhToan'?availableProducts():[];
$selectedQuantities=array_column($orderLines,'SoLuong','MaSanPham');
require_once APP_ROOT . '/services/checkin_service.php';
$ticketCredential = in_array($ticket['TrangThai'],['DaThanhToan','DaSuDung'],true) && $payment && $payment['TrangThai']==='ThanhCong' ? ensureTicketCredential((int)$ticket['MaVe']) : null;
$canReview = $ticket['MaKhachHang'] == $user['MaTaiKhoan'] && canReviewMovie($ticket['MaPhim'], $user['MaTaiKhoan']);
$statusClass = match($ticket['TrangThai']) {
    'DaThanhToan' => 'badge-ok', 'ChoThanhToan' => 'badge-warn', 'DaSuDung' => 'badge-info', default => 'badge-info'
};

publicHead('Vé #'.$ticket['MaVe']);
require APP_ROOT . '/views/public/ticket.php';
