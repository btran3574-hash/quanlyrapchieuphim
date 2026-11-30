<?php
// An order groups the existing seat reservation, concessions and one coupon.
// Call mutations only while holding the show and ticket locks, in that order.
function orderForTicket($ticket) {
    $order=query('SELECT * FROM donhang WHERE MaVe=?',[$ticket['MaVe']])->fetch();
    if ($order) return $order;
    query('INSERT IGNORE INTO donhang(MaVe,TongTien) VALUES (?,?)',[$ticket['MaVe'],$ticket['GiaVe']]);
    return query('SELECT * FROM donhang WHERE MaVe=?',[$ticket['MaVe']])->fetch();
}
function orderItems($id) {
    return query('SELECT * FROM donhang_sanpham WHERE MaVe=? ORDER BY MaSanPham',[$id])->fetchAll();
}
function availableProducts() {
    return query('SELECT * FROM sanpham WHERE DangBan=1 ORDER BY Loai,TenSanPham,MaSanPham')->fetchAll();
}
// Food subtotal and returned discount are in integer hundredths.
function couponDiscount($ticket,$food,$code,$lock=false) {
    $code=strtoupper(trim($code));
    if ($code==='') return [null,0];
    if (!preg_match('/^[A-Z0-9_-]{3,30}$/D',$code)) throw new RuntimeException('Mã giảm giá gồm 3–30 ký tự chữ, số, dấu gạch ngang hoặc gạch dưới.');
    if (!$ticket['MaKhachHang']) throw new RuntimeException('Cần chọn khách có tài khoản để sử dụng mã giảm giá.');
    $coupon=query('SELECT * FROM magiamgia WHERE Ma=?'.($lock?' FOR UPDATE':''),[$code])->fetch();
    $now=date('Y-m-d H:i:s');
    if (!$coupon || !$coupon['HoatDong'] || $coupon['BatDau']>$now || $coupon['KetThuc']<$now) throw new RuntimeException('Mã giảm giá không tồn tại, chưa có hiệu lực hoặc đã hết hạn.');
    $total=amountCents($ticket['GiaVe'])+$food;
    if ($total<amountCents($coupon['DonToiThieu'])) throw new RuntimeException('Đơn hàng cần tối thiểu '.money($coupon['DonToiThieu']).' để áp dụng mã này.');
    $usage=query("SELECT COUNT(*) AS Tong,COALESCE(SUM(v.MaKhachHang=?),0) AS CaNhan FROM donhang d JOIN ve v ON v.MaVe=d.MaVe JOIN thanhtoan t ON t.MaVe=v.MaVe AND t.TrangThai='ThanhCong' WHERE d.MaGiamGia=? AND v.TrangThai IN ('DaThanhToan','DaSuDung')",[$ticket['MaKhachHang'],$coupon['MaGiamGia']])->fetch();
    if ($usage['Tong']>=$coupon['TongLuot'] || $usage['CaNhan']>=$coupon['MoiTaiKhoan']) throw new RuntimeException('Mã giảm giá đã hết lượt hoặc tài khoản đã dùng đủ số lần.');
    $base=match($coupon['PhamVi']) {'Ve'=>amountCents($ticket['GiaVe']),'BongNuoc'=>$food,'TatCa'=>$total,default=>throw new RuntimeException('Phạm vi mã giảm giá không hợp lệ.')};
    if ($base<=0) throw new RuntimeException('Đơn hàng chưa có sản phẩm thuộc phạm vi giảm giá.');
    $value=(int)$coupon['GiaTri'];
    if ($value<1 || ($coupon['Kieu']==='PhanTram' && $value>100)) throw new RuntimeException('Giá trị mã giảm giá không hợp lệ.');
    $discount=match($coupon['Kieu']) {'PhanTram'=>intdiv($base*$value,100),'SoTien'=>amountCents($coupon['GiaTri']),default=>throw new RuntimeException('Loại mã giảm giá không hợp lệ.')};
    if ($coupon['Kieu']==='PhanTram' && (int)$coupon['GiamToiDa']>0) $discount=min($discount,amountCents($coupon['GiamToiDa']));
    return [$coupon,max(0,min($base,$discount))];
}
function saveOrderSelection($ticket,$quantities,$code) {
    if (!is_array($quantities) || count($quantities)>100) throw new RuntimeException('Danh sách bỏng nước không hợp lệ.');
    $selected=[];
    foreach ($quantities as $id=>$qty) {
        if (!is_scalar($qty) || !preg_match('/^(0|[1-9]|10)$/D',(string)$qty)) throw new RuntimeException('Mỗi món được chọn từ 0 đến 10 phần.');
        if ((int)$qty===0) continue;
        $selected[positiveInt($id)]=(int)$qty;
    }
    if (count($selected)>20) throw new RuntimeException('Mỗi đơn tối đa 20 loại sản phẩm.');
    ksort($selected); $lines=[]; $food=0;
    foreach ($selected as $id=>$qty) {
        $p=query('SELECT * FROM sanpham WHERE MaSanPham=? FOR UPDATE',[$id])->fetch();
        if (!$p || !$p['DangBan']) throw new RuntimeException('Một món đã ngừng bán. Vui lòng chọn lại.');
        $price=amountCents($p['Gia']);
        if ($price<100000 || $price>100000000) throw new RuntimeException('Giá sản phẩm không hợp lệ.');
        $food+=$price*$qty; $lines[]=[$id,$p['TenSanPham'],decimalAmount($price),$qty];
    }
    if ($food+amountCents($ticket['GiaVe'])>9999999999) throw new RuntimeException('Tổng tiền đơn hàng vượt giới hạn.');
    [$coupon,$discount]=couponDiscount($ticket,$food,$code,true);
    orderForTicket($ticket);
    query('DELETE FROM donhang_sanpham WHERE MaVe=?',[$ticket['MaVe']]);
    foreach ($lines as $line) query('INSERT INTO donhang_sanpham(MaVe,MaSanPham,TenSanPham,DonGia,SoLuong) VALUES (?,?,?,?,?)',[$ticket['MaVe'],...$line]);
    query('UPDATE donhang SET MaGiamGia=?,MaDaApDung=?,TienBongNuoc=?,TienGiam=?,TongTien=? WHERE MaVe=?',[$coupon['MaGiamGia']??null,$coupon['Ma']??null,decimalAmount($food),decimalAmount($discount),decimalAmount(amountCents($ticket['GiaVe'])+$food-$discount),$ticket['MaVe']]);
}
function validateOrderPayment($ticket) {
    $order=orderForTicket($ticket);
    // Prices are held with the reservation; availability is checked again at payment.
    foreach (orderItems($ticket['MaVe']) as $line) {
        $p=query('SELECT DangBan FROM sanpham WHERE MaSanPham=? FOR UPDATE',[$line['MaSanPham']])->fetch();
        if (!$p || !$p['DangBan']) throw new RuntimeException('Một món đã ngừng bán. Vui lòng cập nhật bỏng nước trước khi thanh toán.');
    }
    [,$discount]=couponDiscount($ticket,amountCents($order['TienBongNuoc']),$order['MaDaApDung']??'',true);
    $total=amountCents($ticket['GiaVe'])+amountCents($order['TienBongNuoc'])-$discount;
    if ($discount!==amountCents($order['TienGiam']) || $total!==amountCents($order['TongTien'])) throw new RuntimeException('Ưu đãi đã thay đổi. Vui lòng cập nhật đơn và kiểm tra tổng tiền trước khi thanh toán.');
    return $order;
}
function deliverOrder($user,$ticket) {
    if (!in_array($user['VaiTro'],['NhanVien','QuanTriVien'],true)) throw new RuntimeException('Chỉ nhân viên được giao bỏng nước.');
    $order=orderForTicket($ticket);
    if (!in_array($ticket['TrangThai'],['DaThanhToan','DaSuDung'],true) || !query("SELECT MaVe FROM thanhtoan WHERE MaVe=? AND TrangThai='ThanhCong'",[$ticket['MaVe']])->fetch()) throw new RuntimeException('Đơn chưa thanh toán thành công.');
    if (!orderItems($ticket['MaVe'])) throw new RuntimeException('Đơn không có bỏng nước.');
    if ($order['GiaoDoLuc']) throw new RuntimeException('Đơn đã giao bỏng nước, không thể nhận lần hai.');
    query('UPDATE donhang SET GiaoDoLuc=NOW(),MaNguoiGiao=? WHERE MaVe=?',[$user['MaTaiKhoan'],$ticket['MaVe']]);
}
