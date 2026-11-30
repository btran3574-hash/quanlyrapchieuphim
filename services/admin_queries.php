<?php
// SQL fragments below are defined by the application, never supplied by a request.
function pagedSelect($columns, $fromWhere, $params, $order) {
    $pager = pagination((int)query("SELECT COUNT(*) $fromWhere",$params)->fetchColumn());
    $limit = $pager['per_page']; $offset = $pager['offset'];
    return [query("SELECT $columns $fromWhere ORDER BY $order LIMIT $limit OFFSET $offset",$params)->fetchAll(),$pager];
}
function adminCatalogList($cfg,$q) {
    return pagedSelect('*',"FROM {$cfg['table']} WHERE {$cfg['search']} LIKE ? ESCAPE '!'",[likePattern($q)],"{$cfg['pk']} DESC");
}
function adminAccountList($q) {
    return pagedSelect('MaTaiKhoan,TenDangNhap,Email,VaiTro,TrangThai',"FROM taikhoan WHERE TenDangNhap LIKE ? ESCAPE '!' OR Email LIKE ? ESCAPE '!'",[likePattern($q),likePattern($q)],'MaTaiKhoan DESC');
}
function adminShowList($q) {
    return pagedSelect('s.*,p.TenPhim,r.TenPhong',"FROM suatchieu s JOIN phim p ON p.MaPhim=s.MaPhim JOIN phongchieu r ON r.MaPhong=s.MaPhong WHERE p.TenPhim LIKE ? ESCAPE '!'",[likePattern($q)],'s.ThoiGianBatDau DESC,s.MaSuatChieu DESC');
}
function adminTicketList($q,$showId='',$invalid=false) {
    $pattern=likePattern($q);
    $from="FROM ve v JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu JOIN phim p ON p.MaPhim=s.MaPhim JOIN phongchieu r ON r.MaPhong=s.MaPhong JOIN ghe g ON g.MaGhe=v.MaGhe LEFT JOIN taikhoan k ON k.MaTaiKhoan=v.MaKhachHang WHERE (p.TenPhim LIKE ? ESCAPE '!' OR v.MaVe=? OR v.TenNguoiMua LIKE ? ESCAPE '!' OR v.SoDienThoaiNguoiMua LIKE ? ESCAPE '!' OR k.TenDangNhap LIKE ? ESCAPE '!' OR k.Email LIKE ? ESCAPE '!')";
    $params=[$pattern,ctype_digit($q)?$q:0,$pattern,$pattern,$pattern,$pattern];
    if($invalid) $from.=' AND 1=0';
    elseif($showId!=='') {$from.=' AND v.MaSuatChieu=?';$params[]=$showId;}
    return pagedSelect("v.*,(SELECT TongTien FROM donhang d WHERE d.MaVe=v.MaVe) AS TongDon,p.TenPhim,r.TenPhong,g.HangGhe,g.SoGhe,s.ThoiGianBatDau,COALESCE(k.TenDangNhap,v.TenNguoiMua,'Khách mua tại quầy') AS KhachHang",$from,$params,'v.MaVe DESC');
}
