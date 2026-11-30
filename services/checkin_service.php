<?php
// Opaque credentials contain no customer information and cannot be guessed from ticket IDs.
function ensureTicketCredential($ticketId) {
    $token = 'RV-' . bin2hex(random_bytes(16));
    query("UPDATE ve SET MaSoatVe=? WHERE MaVe=? AND MaSoatVe IS NULL AND TrangThai IN ('DaThanhToan','DaSuDung')", [$token,$ticketId]);
    return query('SELECT MaSoatVe FROM ve WHERE MaVe=?',[$ticketId])->fetchColumn();
}
function findCheckinTicket($code) {
    $code = trim($code);
    if (preg_match('/^RV-[a-f0-9]{32}$/D',$code)) {
        $where = 'v.MaSoatVe=?';
    } elseif (preg_match('/^#?[1-9][0-9]{0,9}$/D',$code)) {
        $where = 'v.MaVe=?'; $code = ltrim($code,'#');
    } else {
        throw new RuntimeException('Nhập mã vé dạng #123 hoặc quét mã QR trên vé.');
    }
    $ticket = query('SELECT v.*,p.TenPhim,r.TenPhong,g.HangGhe,g.SoGhe,s.ThoiGianBatDau,s.ThoiGianKetThuc,n.TenDangNhap AS NguoiSoat FROM ve v JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu JOIN phim p ON p.MaPhim=s.MaPhim JOIN phongchieu r ON r.MaPhong=s.MaPhong JOIN ghe g ON g.MaGhe=v.MaGhe LEFT JOIN taikhoan n ON n.MaTaiKhoan=v.MaNguoiSoat WHERE '.$where,[$code])->fetch();
    if (!$ticket) throw new RuntimeException('Không tìm thấy vé. Vui lòng kiểm tra lại mã.');
    return $ticket;
}
