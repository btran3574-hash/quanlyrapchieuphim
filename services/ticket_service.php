<?php
require_once __DIR__ . '/order_service.php';
// Những thao tác liên quan vé/thanh toán cùng nằm trong một transaction.
function lockShow($id) {
    $show = query('SELECT * FROM suatchieu WHERE MaSuatChieu=? FOR UPDATE',[$id])->fetch();
    if (!$show) throw new RuntimeException('Suất chiếu không tồn tại.');
    return $show;
}
function ensureBookable($show) {
    $room = query('SELECT * FROM phongchieu WHERE MaPhong=? FOR UPDATE',[$show['MaPhong']])->fetch();
    $movie = query('SELECT * FROM phim WHERE MaPhim=? FOR UPDATE',[$show['MaPhim']])->fetch();
    if ($show['TrangThai']!=='MoBan' || $show['ThoiGianBatDau']<=date('Y-m-d H:i:s') || $room['TrangThai']!=='HoatDong' || $movie['TrangThai']==='NgungChieu') throw new RuntimeException('Suất chiếu đã bắt đầu, đóng bán, hoặc phim/phòng tạm ngừng phục vụ.');
}
function bookTicket($user, $showId, $seatId, $customerId = '', $buyerType = '', $buyerName = '', $buyerPhone = '') {
    global $pdo;
    $pdo->beginTransaction();
    $show = lockShow($showId);
    releaseExpiredShowReservations($showId);
    ensureBookable($show);
    $seat = query('SELECT * FROM ghe WHERE MaGhe=? FOR UPDATE',[$seatId])->fetch();
    if (!$seat || $seat['MaPhong']!=$show['MaPhong'] || $seat['TrangThai']!=='SuDung') throw new RuntimeException('Ghế không thuộc phòng chiếu hoặc đang bảo trì.');
    if (query('SELECT MaVe FROM ve WHERE MaSuatChieu=? AND MaGhe=?',[$showId,$seatId])->fetch()) throw new RuntimeException('Ghế vừa được người khác đặt. Vui lòng chọn ghế khác.');
    $customer = $user['VaiTro']==='KhachHang' ? $user['MaTaiKhoan'] : null;
    $employee = $user['VaiTro']==='KhachHang' ? null : $user['MaTaiKhoan'];
    $name = $user['TenDangNhap']; $phone = null;
    if ($employee) {
        if (!in_array($user['VaiTro'], ['NhanVien','QuanTriVien'], true)) throw new RuntimeException('Bạn không có quyền bán vé.');
        if (!in_array($buyerType, ['self','account','counter'], true)) throw new RuntimeException('Vui lòng chọn tự đặt, khách có tài khoản hoặc khách mua tại quầy.');
        if ($buyerType === 'self') {
            $customer = $user['MaTaiKhoan'];
            $employee = null;
        } elseif ($buyerType === 'account') {
            if ($customerId === '') throw new RuntimeException('Vui lòng tìm và chọn tài khoản khách hàng.');
            $customer = positiveInt($customerId);
            $account = query("SELECT TenDangNhap FROM taikhoan WHERE MaTaiKhoan=? AND VaiTro='KhachHang' AND TrangThai='HoatDong' FOR UPDATE", [$customer])->fetch();
            if (!$account) throw new RuntimeException('Tài khoản khách không hợp lệ hoặc đã bị khóa. Vui lòng chọn lại.');
            $name = $account['TenDangNhap'];
        } else {
            $name = trim($buyerName); $phone = trim($buyerPhone);
            if (mb_strlen($name) > 100) throw new RuntimeException('Tên người mua tối đa 100 ký tự.');
            if ($phone !== '' && (!preg_match('/^\+?[0-9 ().-]{7,30}$/', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 7 || strlen(preg_replace('/\D/', '', $phone)) > 15)) throw new RuntimeException('Số điện thoại không hợp lệ, cần từ 7 đến 15 chữ số.');
            $name = $name === '' ? null : $name;
            $phone = $phone === '' ? null : (str_starts_with($phone, '+') ? '+' : '') . preg_replace('/\D/', '', $phone);
        }
    }
    // UNIQUE(MaSuatChieu,MaGhe) của database là lớp bảo vệ cuối cùng chống trùng ghế.
    $holdMinutes = (int)appConfig('reservation_minutes');
    query("INSERT INTO ve (MaSuatChieu,MaGhe,MaKhachHang,MaNhanVien,GiaVe,TenNguoiMua,SoDienThoaiNguoiMua,HetHanLuc) VALUES (?,?,?,?,?,?,?,LEAST(DATE_ADD(NOW(),INTERVAL $holdMinutes MINUTE),?))",[$showId,$seatId,$customer,$employee,$show['GiaVe'],$name,$phone,$show['ThoiGianBatDau']]);
    $id = $pdo->lastInsertId();
    query('INSERT INTO donhang(MaVe,TongTien) VALUES (?,?)',[$id,$show['GiaVe']]);
    logAudit('create','ve',$id,'Bán / giữ ghế cho vé #'.$id,$user);
    $pdo->commit(); return $id;
}
function changeTicket($user, $ticketId, $action, $method = '', $result = '', $ownOnly = false, $quantities = [], $couponCode = '') {
    global $pdo;
    // After waiting for a coupon lock, usage counts must see the latest commit.
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $pdo->beginTransaction();
    $initial = query('SELECT MaSuatChieu FROM ve WHERE MaVe=?',[$ticketId])->fetch();
    if (!$initial) throw new RuntimeException('Không tìm thấy vé.');
    $show = lockShow($initial['MaSuatChieu']);
    $ticket = query('SELECT * FROM ve WHERE MaVe=? FOR UPDATE',[$ticketId])->fetch();
    if (!$ticket || (($ownOnly || $user['VaiTro']==='KhachHang') && $ticket['MaKhachHang']!=$user['MaTaiKhoan'])) throw new RuntimeException('Bạn không có quyền thao tác vé này.');
    $deadline = reservationDeadline($ticket);
    if ($ticket['TrangThai']==='ChoThanhToan' && $deadline<=date('Y-m-d H:i:s')) {
        releaseExpiredShowReservations($show['MaSuatChieu']);
        $pdo->commit();
        throw new RuntimeException('Đã hết thời gian giữ ghế. Vui lòng chọn ghế và đặt vé lại.');
    }
    if ($action==='order') {
        if ($ticket['TrangThai']!=='ChoThanhToan') throw new RuntimeException('Không thể sửa đơn đã thanh toán.');
        ensureBookable($show);
        saveOrderSelection($ticket,$quantities,$couponCode);
    } elseif ($action==='deliver') {
        if ($show['TrangThai']==='DaHuy') throw new RuntimeException('Suất chiếu đã hủy, vui lòng liên hệ quản trị để xử lý đơn.');
        deliverOrder($user,$ticket);
    } elseif ($action==='pay') {
        if (!in_array($method,['TienMat','ChuyenKhoan'],true) || ($user['VaiTro']==='KhachHang' && $method!=='ChuyenKhoan')) throw new RuntimeException('Phương thức thanh toán không hợp lệ. Khách hàng thanh toán mô phỏng bằng chuyển khoản.');
        if (!in_array($result,['ThanhCong','ThatBai'],true)) throw new RuntimeException('Kết quả mô phỏng không hợp lệ.');
        if ($ticket['TrangThai']!=='ChoThanhToan') throw new RuntimeException('Vé đã được thanh toán; không thu tiền lần nữa.');
        ensureBookable($show);
        $seat = query('SELECT TrangThai FROM ghe WHERE MaGhe=? FOR UPDATE',[$ticket['MaGhe']])->fetch();
        if (!$seat || $seat['TrangThai']!=='SuDung') throw new RuntimeException('Ghế đang bảo trì. Vui lòng liên hệ nhân viên hoặc hủy vé chưa thanh toán.');
        $order=validateOrderPayment($ticket);
        query('INSERT INTO thanhtoan (MaVe,SoTien,PhuongThuc,TrangThai) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE SoTien=VALUES(SoTien),PhuongThuc=VALUES(PhuongThuc),TrangThai=VALUES(TrangThai),ThoiGianThanhToan=CURRENT_TIMESTAMP',[$ticketId,$order['TongTien'],$method,$result]);
        if ($result==='ThanhCong') query("UPDATE ve SET TrangThai='DaThanhToan' WHERE MaVe=?",[$ticketId]);
    } elseif ($action==='cancel') {
        if ($ticket['TrangThai']!=='ChoThanhToan') throw new RuntimeException('Chỉ hủy vé chưa thanh toán. Vé đã thanh toán được giữ để đối soát.');
        if (query("SELECT MaThanhToan FROM thanhtoan WHERE MaVe=? AND TrangThai='ThanhCong'",[$ticketId])->fetch()) throw new RuntimeException('Vé có thanh toán thành công, không thể hủy.');
        // Schema không có trạng thái DaHuy cho vé: xóa đặt chỗ chưa trả tiền để nhả ghế.
        query('DELETE FROM thanhtoan WHERE MaVe=?',[$ticketId]);
        query('DELETE FROM ve WHERE MaVe=?',[$ticketId]);
    } elseif ($action==='checkin') {
        if ($user['VaiTro']==='KhachHang') throw new RuntimeException('Chỉ nhân viên hoặc quản trị viên được soát vé.');
        if ($ticket['TrangThai']!=='DaThanhToan') throw new RuntimeException('Chỉ soát vé đã thanh toán và chưa sử dụng.');
        if ($show['TrangThai']==='DaHuy' || time()<strtotime($show['ThoiGianBatDau'])-1800 || time()>strtotime($show['ThoiGianKetThuc'])) throw new RuntimeException('Soát vé từ 30 phút trước giờ chiếu đến khi suất chiếu kết thúc.');
        if (!query("SELECT MaThanhToan FROM thanhtoan WHERE MaVe=? AND TrangThai='ThanhCong'",[$ticketId])->fetch()) throw new RuntimeException('Vé chưa có thanh toán thành công.');
        query("UPDATE ve SET TrangThai='DaSuDung',SoatVeLuc=NOW(),MaNguoiSoat=? WHERE MaVe=?",[$user['MaTaiKhoan'],$ticketId]);
    } else throw new RuntimeException('Thao tác không hợp lệ.');
    logAudit($action==='order'?'update':$action,'ve',$ticketId,'Thao tác '.($action==='pay'?'thanh toán '.$result:$action).' trên vé #'.$ticketId,$user);
    $pdo->commit();
    return $ticket['MaKhachHang'] == $user['MaTaiKhoan'];
}
