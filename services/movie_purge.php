<?php
require_once __DIR__.'/backup_service.php';
function movieSettingsAfterPurge($movieId,$rows) {
    $updates=[];
    foreach ($rows as $row) {
        $value=json_decode($row['NoiDung'],true);
        if (!is_array($value)) continue;
        $before=$value;
        if (str_starts_with($row['MaCaiDat'],'appearance_home_') && is_array($value['featured']??null)) {
            $value['featured']=array_values(array_filter($value['featured'],fn($id)=>!is_scalar($id) || (string)$id!==(string)$movieId));
        }
        if (str_starts_with($row['MaCaiDat'],'appearance_banners_') && is_array($value['items']??null)) {
            $kept=array_values(array_filter($value['items'],fn($item)=>!is_array($item) || !is_scalar($item['movie']??null) || (string)$item['movie']!==(string)$movieId));
            if ($kept!==$value['items']) {
                $value['items']=$kept;
                if (!array_filter($kept,fn($item)=>is_array($item) && !empty($item['enabled']))) $value['enabled']=false;
            }
        }
        if ($before!==$value) $updates[$row['MaCaiDat']]=json_encode($value,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    }
    return $updates;
}
function moviePurgePlan($movieId) {
    $movie=query('SELECT * FROM phim WHERE MaPhim=?',[$movieId])->fetch();
    if (!$movie) throw new RuntimeException('Phim không còn tồn tại.');
    $shows=query('SELECT s.*,r.TenPhong FROM suatchieu s JOIN phongchieu r ON r.MaPhong=s.MaPhong WHERE s.MaPhim=? ORDER BY s.MaSuatChieu',[$movieId])->fetchAll();
    $tickets=query('SELECT v.* FROM ve v JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu WHERE s.MaPhim=? ORDER BY v.MaVe',[$movieId])->fetchAll();
    $payments=query('SELECT t.* FROM thanhtoan t JOIN ve v ON v.MaVe=t.MaVe JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu WHERE s.MaPhim=? ORDER BY t.MaThanhToan',[$movieId])->fetchAll();
    $orders=query('SELECT d.* FROM donhang d JOIN ve v ON v.MaVe=d.MaVe JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu WHERE s.MaPhim=? ORDER BY d.MaVe',[$movieId])->fetchAll();
    $items=query('SELECT d.* FROM donhang_sanpham d JOIN ve v ON v.MaVe=d.MaVe JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu WHERE s.MaPhim=? ORDER BY d.MaVe,d.MaSanPham',[$movieId])->fetchAll();
    $reviews=query('SELECT * FROM danhgia WHERE MaPhim=? ORDER BY MaDanhGia',[$movieId])->fetchAll();
    $genres=query('SELECT * FROM phim_theloai WHERE MaPhim=? ORDER BY MaTheLoai',[$movieId])->fetchAll();
    $settings=query("SELECT * FROM caidatgiaodien WHERE MaCaiDat IN ('appearance_home_live','appearance_home_draft','appearance_banners_live','appearance_banners_draft') ORDER BY MaCaiDat")->fetchAll();
    $snapshot=hash('sha256',json_encode([$movie,$shows,$tickets,$payments,$orders,$items,$reviews,$genres,$settings],JSON_THROW_ON_ERROR));
    $paid=0;foreach ($payments as $payment) if ($payment['TrangThai']==='ThanhCong') $paid+=amountCents($payment['SoTien']);
    return ['movie'=>$movie,'shows'=>$shows,'tickets'=>$tickets,'payments'=>$payments,'orders'=>$orders,'items'=>$items,'reviews'=>$reviews,'genres'=>$genres,'settings_updates'=>movieSettingsAfterPurge($movieId,$settings),'snapshot'=>$snapshot,'paid_cents'=>$paid];
}
function purgeMovie($actor,$movieId,$expectedSnapshot,$confirmation) {
    global $pdo;
    if (($actor['VaiTro']??'')!=='QuanTriVien') throw new RuntimeException('Chỉ quản trị viên được xóa toàn bộ dữ liệu phim.');
    $movieId=positiveInt($movieId);
    databaseGate(true);
    $version=query("SELECT NoiDung FROM caidatgiaodien WHERE MaCaiDat='system_auth_version'")->fetchColumn()?:'initial';
    if (isset($_SESSION['auth_version']) && $_SESSION['auth_version']!==$version) throw new RuntimeException('Dữ liệu đã được khôi phục. Vui lòng đăng nhập lại.');
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $pdo->beginTransaction();
    try {
        query('SELECT MaPhim FROM phim WHERE MaPhim=? FOR UPDATE',[$movieId])->fetchAll();
        query('SELECT MaSuatChieu FROM suatchieu WHERE MaPhim=? ORDER BY MaSuatChieu FOR UPDATE',[$movieId])->fetchAll();
        foreach (['ve'=>'v','thanhtoan'=>'t','donhang'=>'d','donhang_sanpham'=>'d'] as $table=>$alias) {
            $joins=$table==='ve'?'':" JOIN ve v ON v.MaVe=$alias.MaVe";
            query("SELECT $alias.MaVe FROM `$table` $alias $joins JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu WHERE s.MaPhim=? ORDER BY $alias.MaVe FOR UPDATE",[$movieId])->fetchAll();
        }
        query('SELECT MaDanhGia FROM danhgia WHERE MaPhim=? FOR UPDATE',[$movieId])->fetchAll();
        query('SELECT MaTheLoai FROM phim_theloai WHERE MaPhim=? FOR UPDATE',[$movieId])->fetchAll();
        query("SELECT MaCaiDat FROM caidatgiaodien WHERE MaCaiDat IN ('appearance_home_live','appearance_home_draft','appearance_banners_live','appearance_banners_draft') FOR UPDATE")->fetchAll();
        $plan=moviePurgePlan($movieId);
        if (!hash_equals($plan['snapshot'],$expectedSnapshot)) throw new RuntimeException('Phim hoặc dữ liệu liên quan đã thay đổi. Vui lòng kiểm tra lại danh sách trước khi xác nhận.');
        if ($confirmation!==$plan['movie']['TenPhim']) throw new RuntimeException('Nhập đúng tên phim để xác nhận xóa toàn bộ dữ liệu.');
        $backup=storeSnapshot(encodeSnapshot(snapshotTables()),'before-movie-delete');
        query('DELETE v FROM ve v JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu WHERE s.MaPhim=?',[$movieId]);
        query('DELETE FROM suatchieu WHERE MaPhim=?',[$movieId]);
        query('DELETE FROM danhgia WHERE MaPhim=?',[$movieId]);
        query('DELETE FROM phim_theloai WHERE MaPhim=?',[$movieId]);
        query('DELETE FROM phim WHERE MaPhim=?',[$movieId]);
        foreach ($plan['settings_updates'] as $key=>$json) {
            query('UPDATE caidatgiaodien SET NoiDung=? WHERE MaCaiDat=?',[$json,$key]);
            forgetSettingRecord($key);
        }
        $message='Đã xóa toàn bộ phim “'.$plan['movie']['TenPhim'].'”, '.count($plan['shows']).' suất chiếu, '.count($plan['tickets']).' vé và dữ liệu đi kèm. Bản dự phòng: '.$backup;
        logAudit('backup','database',null,'Tự sao lưu trước khi xóa phim: '.$backup,$actor);
        logAudit('delete','phim',$movieId,$message,$actor);
        $pdo->commit();
        return ['message'=>$message,'backup'=>$backup];
    } catch (Throwable $e) {if ($pdo->inTransaction()) $pdo->rollBack();throw $e;}
}
