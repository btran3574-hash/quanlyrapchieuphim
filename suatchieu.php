<?php
require __DIR__ . '/admin_app.php';
require_once APP_ROOT . '/services/admin_queries.php';
$error=''; $id=0; $data=[];
$movieRows=query('SELECT MaPhim,TenPhim,ThoiLuong FROM phim ORDER BY TenPhim')->fetchAll();
$movies=array_column($movieRows,'TenPhim','MaPhim');
$durations=array_column($movieRows,'ThoiLuong','MaPhim');
$rooms=query('SELECT MaPhong,TenPhong FROM phongchieu ORDER BY TenPhong')->fetchAll(PDO::FETCH_KEY_PAIR);
if($_SERVER['REQUEST_METHOD']==='POST') {
    requireLogin(['QuanTriVien']);
    checkCsrf();
    try {
        $id=input('id')==='0'?0:positiveInt(input('id'));
        $action=input('action');
        if(!in_array($action,['save','delete'],true)) throw new RuntimeException('Thao tác không hợp lệ.');
        $pdo->beginTransaction();
        $roomId=positiveInt(input('MaPhong'));
        $room=query('SELECT * FROM phongchieu WHERE MaPhong=? FOR UPDATE',[$roomId])->fetch();
        if(!$room) throw new RuntimeException('Phòng không tồn tại.');
        $old=$id?query('SELECT * FROM suatchieu WHERE MaSuatChieu=? FOR UPDATE',[$id])->fetch():null;
        if($id && !$old) throw new RuntimeException('Suất chiếu không tồn tại.');
        if($action==='delete') {
            if(!$id) throw new RuntimeException('Thiếu mã suất chiếu.');
            query('DELETE FROM suatchieu WHERE MaSuatChieu=?',[$id]);
        } else {
            $movieId=positiveInt(input('MaPhim'));
            $movie=query('SELECT * FROM phim WHERE MaPhim=? FOR UPDATE',[$movieId])->fetch();
            if(!$movie) throw new RuntimeException('Phim không tồn tại.');
            $day=input('NgayChieu'); $startTime=input('GioBatDau'); $endTime=input('GioKetThuc');
            $price=input('GiaVe'); $status=input('TrangThai');
            if(!validDate($day) || !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/',$startTime)) throw new RuntimeException('Ngày chiếu hoặc giờ bắt đầu không hợp lệ.');
            $startAt=new DateTimeImmutable($day.' '.$startTime.':00');
            if(input('TuChinhKetThuc')==='1') {
                if(!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/',$endTime)) throw new RuntimeException('Giờ kết thúc không hợp lệ.');
                $endAt=new DateTimeImmutable($day.' '.$endTime.':00');
                if($endAt<=$startAt) $endAt=$endAt->modify('+1 day');
                // Preserve an existing schedule exactly when only its status is edited.
                if($old && substr($old['ThoiGianBatDau'],0,16)===$day.' '.$startTime && substr($old['ThoiGianKetThuc'],11,5)===$endTime) {
                    $startAt=new DateTimeImmutable($old['ThoiGianBatDau']);
                    $endAt=new DateTimeImmutable($old['ThoiGianKetThuc']);
                }
            } else {
                $endAt=$startAt->modify('+'.(int)$movie['ThoiLuong'].' minutes');
            }
            if($endAt<=$startAt || (int)$endAt->format('Y')>9999) throw new RuntimeException('Thời gian kết thúc không hợp lệ.');
            if(!preg_match('/^\d{1,8}(\.\d{1,2})?$/',$price)) throw new RuntimeException('Giá vé không hợp lệ.');
            if(!in_array($status,appConfig('statuses.show'),true)) throw new RuntimeException('Trạng thái không hợp lệ.');
            $startSql=$startAt->format('Y-m-d H:i:s'); $endSql=$endAt->format('Y-m-d H:i:s');
            $hasTickets=$id && query('SELECT COUNT(*) FROM ve WHERE MaSuatChieu=?',[$id])->fetchColumn()>0;
            if($hasTickets && ($old['MaPhim']!=$movieId || $old['MaPhong']!=$roomId || $old['ThoiGianBatDau']!==$startSql || $old['ThoiGianKetThuc']!==$endSql || (float)$old['GiaVe']!==(float)$price || $status==='DaHuy')) throw new RuntimeException('Suất đã có vé: chỉ được chuyển Mở bán / Đóng bán.');
            if(!$hasTickets && $startSql<=date('Y-m-d H:i:s')) throw new RuntimeException('Thời gian bắt đầu phải ở tương lai.');
            if(strtotime($endSql)-strtotime($startSql)<(int)$movie['ThoiLuong']*60) throw new RuntimeException('Khoảng thời gian ngắn hơn thời lượng phim.');
            if($status==='MoBan' && ($room['TrangThai']!=='HoatDong' || $movie['TrangThai']==='NgungChieu')) throw new RuntimeException('Chỉ mở bán khi phòng hoạt động và phim chưa ngừng.');
            if($status!=='DaHuy' && query("SELECT MaSuatChieu FROM suatchieu WHERE MaPhong=? AND MaSuatChieu<>? AND TrangThai<>'DaHuy' AND ThoiGianBatDau<? AND ThoiGianKetThuc>? LIMIT 1",[$roomId,$id,$endSql,$startSql])->fetch()) throw new RuntimeException('Lịch chiếu bị trùng.');
            $params=[$movieId,$roomId,$startSql,$endSql,$price,$status];
            if($id){$params[]=$id;query('UPDATE suatchieu SET MaPhim=?,MaPhong=?,ThoiGianBatDau=?,ThoiGianKetThuc=?,GiaVe=?,TrangThai=? WHERE MaSuatChieu=?',$params);}
            else query('INSERT INTO suatchieu (MaPhim,MaPhong,ThoiGianBatDau,ThoiGianKetThuc,GiaVe,TrangThai) VALUES (?,?,?,?,?,?)',$params);
        }
        $auditId=$id?:$pdo->lastInsertId();
        logAudit($action==='delete'?'delete':($old?'update':'create'),'suatchieu',$auditId,$action==='delete'?'Xóa suất chiếu #'.$auditId:'Lưu suất chiếu #'.$auditId.' · '.$startSql.' · Giá '.money($price));
        $pdo->commit();flash('Đã cập nhật suất chiếu.');redirect('suatchieu.php');
    }catch(Throwable $e){$error=errorMessage($e);$data=$_POST;}
}elseif(input('sua',$_GET)!==''){
    $data=query('SELECT * FROM suatchieu WHERE MaSuatChieu=?',[input('sua',$_GET)])->fetch();
    if($data){
        $id=$data['MaSuatChieu'];
        $data['NgayChieu']=substr($data['ThoiGianBatDau'],0,10);
        $data['GioBatDau']=substr($data['ThoiGianBatDau'],11,5);
        $data['GioKetThuc']=substr($data['ThoiGianKetThuc'],11,5);
        $data['TuChinhKetThuc']='1';
    }
    else {$data=[];$error='Không tìm thấy suất chiếu.';}
}
$q=input('q',$_GET);
[$rows,$pager] = adminShowList($q);

adminPageHead('Quản lý suất chiếu');
require APP_ROOT . '/views/admin/shows.php';
