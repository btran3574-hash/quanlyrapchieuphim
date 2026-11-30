<?php
require_once __DIR__.'/backup_service.php';
function deletionTicketIds($values) {
    if (!is_array($values) || !$values || count($values)>100) throw new RuntimeException('Chọn từ 1 đến 100 vé cần xóa.');
    $ids=[];
    foreach ($values as $value) {
        if (!is_string($value) && !is_int($value)) throw new RuntimeException('Mã vé không hợp lệ.');
        $ids[]=positiveInt($value);
    }
    $ids=array_values(array_unique($ids));sort($ids,SORT_NUMERIC);
    return $ids;
}
function ticketDeletionPlan($ids) {
    $marks=implode(',',array_fill(0,count($ids),'?'));
    $tickets=query("SELECT v.*,s.MaPhim,s.ThoiGianBatDau,p.TenPhim,r.TenPhong,g.HangGhe,g.SoGhe FROM ve v JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu JOIN phim p ON p.MaPhim=s.MaPhim JOIN phongchieu r ON r.MaPhong=s.MaPhong JOIN ghe g ON g.MaGhe=v.MaGhe WHERE v.MaVe IN ($marks) ORDER BY v.MaVe",$ids)->fetchAll();
    if (count($tickets)!==count($ids)) throw new RuntimeException('Một vé đã bị xóa hoặc hết hạn. Vui lòng chọn lại danh sách vé.');
    $payments=query("SELECT * FROM thanhtoan WHERE MaVe IN ($marks) ORDER BY MaVe",$ids)->fetchAll();
    $orders=query("SELECT * FROM donhang WHERE MaVe IN ($marks) ORDER BY MaVe",$ids)->fetchAll();
    $items=query("SELECT * FROM donhang_sanpham WHERE MaVe IN ($marks) ORDER BY MaVe,MaSanPham",$ids)->fetchAll();
    $pairs=[];$params=[];
    foreach ($tickets as $ticket) if ($ticket['MaKhachHang']!==null) $pairs[$ticket['MaPhim'].':'.$ticket['MaKhachHang']]=[$ticket['MaPhim'],$ticket['MaKhachHang']];
    $reviews=[];
    if ($pairs) {
        $conditions=[];
        foreach ($pairs as $pair) {$conditions[]='(d.MaPhim=? AND d.MaTaiKhoan=?)';array_push($params,...$pair);}
        array_push($params,...$ids);
        $reviews=query("SELECT d.* FROM danhgia d WHERE (".implode(' OR ',$conditions).") AND NOT EXISTS (SELECT 1 FROM ve v JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu JOIN thanhtoan t ON t.MaVe=v.MaVe AND t.TrangThai='ThanhCong' WHERE s.MaPhim=d.MaPhim AND v.MaKhachHang=d.MaTaiKhoan AND v.TrangThai IN ('DaThanhToan','DaSuDung') AND v.MaVe NOT IN ($marks)) ORDER BY d.MaDanhGia",$params)->fetchAll();
    }
    $snapshot=hash('sha256',json_encode([$tickets,$payments,$orders,$items,$reviews],JSON_THROW_ON_ERROR));
    $paid=0;foreach ($payments as $payment) if ($payment['TrangThai']==='ThanhCong') $paid+=amountCents($payment['SoTien']);
    return ['ids'=>$ids,'tickets'=>$tickets,'payments'=>$payments,'orders'=>$orders,'items'=>$items,'reviews'=>$reviews,'snapshot'=>$snapshot,'paid_cents'=>$paid];
}
function deleteTicketsPermanently($actor,$ids,$expectedSnapshot) {
    global $pdo;
    if (($actor['VaiTro']??'')!=='QuanTriVien') throw new RuntimeException('Chỉ quản trị viên được xóa vĩnh viễn vé.');
    $ids=deletionTicketIds($ids);
    databaseGate(true);
    $version=query("SELECT NoiDung FROM caidatgiaodien WHERE MaCaiDat='system_auth_version'")->fetchColumn()?:'initial';
    if (isset($_SESSION['auth_version']) && $_SESSION['auth_version']!==$version) throw new RuntimeException('Dữ liệu đã được khôi phục. Vui lòng đăng nhập lại.');
    $marks=implode(',',array_fill(0,count($ids),'?'));
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $pdo->beginTransaction();
    try {
        foreach (['ve','thanhtoan','donhang','donhang_sanpham'] as $table) query("SELECT MaVe FROM `$table` WHERE MaVe IN ($marks) ORDER BY MaVe FOR UPDATE",$ids)->fetchAll();
        $plan=ticketDeletionPlan($ids);
        if (!hash_equals($plan['snapshot'],$expectedSnapshot)) throw new RuntimeException('Vé hoặc đơn hàng đã thay đổi. Vui lòng kiểm tra và xác nhận lại trước khi xóa.');
        $backup=storeSnapshot(encodeSnapshot(snapshotTables()),'before-ticket-delete');
        // Foreign keys remove payments, orders and line items along with each ticket.
        query("DELETE FROM ve WHERE MaVe IN ($marks)",$ids);
        foreach ($plan['reviews'] as $review) query('DELETE FROM danhgia WHERE MaDanhGia=?',[$review['MaDanhGia']]);
        logAudit('backup','database',null,'Tự sao lưu trước khi xóa vé: '.$backup,$actor);
        foreach ($plan['tickets'] as $ticket) logAudit('delete','ve',$ticket['MaVe'],'Xóa vĩnh viễn vé #'.$ticket['MaVe'].' · '.$ticket['TenPhim'].' · Ghế '.$ticket['HangGhe'].$ticket['SoGhe'].' · Bản dự phòng: '.$backup,$actor);
        $pdo->commit();
        return ['count'=>count($ids),'backup'=>$backup];
    } catch (Throwable $e) {if ($pdo->inTransaction()) $pdo->rollBack();throw $e;}
}
