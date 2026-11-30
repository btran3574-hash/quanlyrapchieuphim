<?php
function removeCommerceItem($entity,$id,$archive=false) {
    global $pdo;
    [$table,$key,$status,$references,$referenceKey]=match($entity) {
        'product'=>['sanpham','MaSanPham','DangBan','donhang_sanpham','MaSanPham'],
        'coupon'=>['magiamgia','MaGiamGia','HoatDong','donhang','MaGiamGia'],
        default=>throw new InvalidArgumentException('Danh mục không hợp lệ.')
    };
    $pdo->beginTransaction();
    try {
        if (!query("SELECT $key FROM $table WHERE $key=? FOR UPDATE",[$id])->fetch()) throw new RuntimeException('Dữ liệu đã được xóa hoặc không còn tồn tại.');
        if ($archive) {
            query("UPDATE $table SET $status=0 WHERE $key=?",[$id]);
        } else {
            if (query("SELECT 1 FROM $references WHERE $referenceKey=? LIMIT 1",[$id])->fetch()) throw new RuntimeException('Mục này đã có trong đơn hàng. Hãy dùng nút ngừng bán / tắt mã để giữ lịch sử.');
            query("DELETE FROM $table WHERE $key=?",[$id]);
        }
        logAudit($archive?'archive':'delete',$table,$id,($archive?'Ngừng bán / Tắt':'Xóa').' '.$table.' #'.$id);
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}
function commerceInt($name,$min=0,$max=1000000) {
    $value=filter_var(input($name),FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);
    if ($value===false) throw new RuntimeException('Giá trị '.$name.' không hợp lệ ('.$min.'–'.$max.').');
    return $value;
}
function commerceText($name,$max,$required=true) {
    $value=input($name);
    if (($required && $value==='') || mb_strlen($value)>$max) throw new RuntimeException('Vui lòng nhập '.$name.' hợp lệ, tối đa '.$max.' ký tự.');
    return $value;
}
function commerceChoice($name,$choices) {
    $value=input($name);
    if (!in_array($value,$choices,true)) throw new RuntimeException('Lựa chọn '.$name.' không hợp lệ.');
    return $value;
}
function saveConcession() {
    $id=input('id')!==''?positiveInt(input('id')):null;
    $old=$id?query('SELECT * FROM sanpham WHERE MaSanPham=?',[$id])->fetch():null;
    if ($id && !$old) throw new RuntimeException('Sản phẩm không tồn tại.');
    $price=amountCents(input('Gia'));
    if ($price<100000 || $price>100000000) throw new RuntimeException('Giá sản phẩm phải từ 1.000 đ đến 1.000.000 đ.');
    $data=[commerceText('TenSanPham',100),commerceChoice('Loai',['Bong','Nuoc','Combo']),commerceText('MoTa',500,false),decimalAmount($price),commerceInt('DangBan',0,1)];
    $image=uploadPoster($_FILES['HinhAnh']??null)??($old['HinhAnh']??null);
    $data[]=$image;
    if ($id) query('UPDATE sanpham SET TenSanPham=?,Loai=?,MoTa=?,Gia=?,DangBan=?,HinhAnh=? WHERE MaSanPham=?',[...$data,$id]);
    else query('INSERT INTO sanpham(TenSanPham,Loai,MoTa,Gia,DangBan,HinhAnh) VALUES (?,?,?,?,?,?)',$data);
    return $id?:$GLOBALS['pdo']->lastInsertId();
}
function saveCoupon() {
    $id=input('id')!==''?positiveInt(input('id')):null;
    if ($id && !query('SELECT MaGiamGia FROM magiamgia WHERE MaGiamGia=?',[$id])->fetch()) throw new RuntimeException('Mã giảm giá không tồn tại.');
    $code=strtoupper(commerceText('Ma',30));
    if (!preg_match('/^[A-Z0-9_-]{3,30}$/D',$code)) throw new RuntimeException('Mã gồm 3–30 ký tự chữ, số, dấu gạch ngang hoặc gạch dưới.');
    $kind=commerceChoice('Kieu',['PhanTram','SoTien']);
    $value=commerceInt('GiaTri',1,$kind==='PhanTram'?100:1000000);
    $start=input('BatDau'); $end=input('KetThuc');
    if (!validDate($start,'Y-m-d\TH:i') || !validDate($end,'Y-m-d\TH:i') || $start>=$end) throw new RuntimeException('Thời gian kết thúc phải sau thời gian bắt đầu.');
    $data=[$code,commerceText('Ten',100),$kind,$value,commerceInt('GiamToiDa'),commerceInt('DonToiThieu',0,99000000),commerceChoice('PhamVi',['Ve','BongNuoc','TatCa']),str_replace('T',' ',$start).':00',str_replace('T',' ',$end).':00',commerceInt('TongLuot',1,1000000),commerceInt('MoiTaiKhoan',1,1000000),commerceInt('HoatDong',0,1)];
    if ($id) query('UPDATE magiamgia SET Ma=?,Ten=?,Kieu=?,GiaTri=?,GiamToiDa=?,DonToiThieu=?,PhamVi=?,BatDau=?,KetThuc=?,TongLuot=?,MoiTaiKhoan=?,HoatDong=? WHERE MaGiamGia=?',[...$data,$id]);
    else query('INSERT INTO magiamgia(Ma,Ten,Kieu,GiaTri,GiamToiDa,DonToiThieu,PhamVi,BatDau,KetThuc,TongLuot,MoiTaiKhoan,HoatDong) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',$data);
    return $id?:$GLOBALS['pdo']->lastInsertId();
}
