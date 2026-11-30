<?php
// Store explicit descriptions, never raw form data, credentials or session tokens.
function logAudit($action,$entity,$id,$description,$actor=null) {
    $actor=$actor??currentUser();
    if (!$actor || !in_array($actor['VaiTro'],['NhanVien','QuanTriVien'],true)) return;
    query('INSERT INTO nhatky(MaTaiKhoan,TenTaiKhoan,VaiTro,HanhDong,DoiTuong,MaDoiTuong,MoTa) VALUES (?,?,?,?,?,?,?)',[
        $actor['MaTaiKhoan'],$actor['TenDangNhap'],$actor['VaiTro'],$action,$entity,$id===null?null:(string)$id,mb_substr($description,0,500)
    ]);
}
function auditLabels() {
    return ['create'=>'Thêm mới','update'=>'Cập nhật','delete'=>'Xóa','archive'=>'Ngừng bán / Tắt','draft'=>'Lưu nháp','publish'=>'Xuất bản','bulk'=>'Tạo hàng loạt','batch'=>'Sửa nhiều ghế','pay'=>'Thanh toán','cancel'=>'Hủy đặt chỗ','checkin'=>'Kiểm vé','deliver'=>'Giao bỏng nước','backup'=>'Sao lưu','restore'=>'Khôi phục'];
}
