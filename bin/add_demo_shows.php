<?php
if (PHP_SAPI!=='cli') {http_response_code(404);exit;}
$_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/../app.php';
$catalog=json_decode(file_get_contents(__DIR__.'/data/demo_movies.json'),true,32,JSON_THROW_ON_ERROR);
$price=100000;$target=2;$added=[];
try {
    databaseGate(true);
    $pdo->beginTransaction();
    $rooms=query("SELECT r.* FROM phongchieu r WHERE r.TrangThai='HoatDong' AND EXISTS(SELECT 1 FROM ghe g WHERE g.MaPhong=r.MaPhong AND g.TrangThai='SuDung') ORDER BY r.MaPhong FOR UPDATE")->fetchAll();
    if (!$rooms) throw new RuntimeException('Cần có phòng hoạt động và ghế sử dụng trước khi thêm suất.');
    $movies=[];$counts=[];
    foreach ($catalog as $entry) {
        $movie=query("SELECT * FROM phim WHERE TenPhim=? AND TrangThai<>'NgungChieu' FOR UPDATE",[$entry['title']])->fetch();
        if (!$movie) continue;
        $movies[]=$movie;
        $counts[$movie['MaPhim']]=(int)query("SELECT COUNT(*) FROM suatchieu s JOIN phongchieu r ON r.MaPhong=s.MaPhong WHERE s.MaPhim=? AND s.TrangThai='MoBan' AND s.ThoiGianBatDau>NOW() AND r.TrangThai='HoatDong' AND EXISTS(SELECT 1 FROM ghe g WHERE g.MaPhong=r.MaPhong AND g.TrangThai='SuDung')",[$movie['MaPhim']])->fetchColumn();
    }
    $tomorrow=(new DateTimeImmutable('today'))->modify('+1 day');
    for ($round=0;$round<$target;$round++) foreach ($movies as $movie) {
        if ($counts[$movie['MaPhim']]>=$target) continue;
        $scheduled=false;
        for ($offset=0;$offset<30 && !$scheduled;$offset++) {
            $day=$tomorrow->modify('+'.$offset.' days')->format('Y-m-d');
            if (($movie['NgayKhoiChieu'] && $day<$movie['NgayKhoiChieu']) || ($movie['NgayKetThuc'] && $day>$movie['NgayKetThuc'])) continue;
            foreach (['09:00','12:30','16:00','19:30'] as $time) {
                $start=new DateTimeImmutable($day.' '.$time);
                $end=$start->modify('+'.(int)$movie['ThoiLuong'].' minutes');
                if ($end>new DateTimeImmutable($day.' 23:00')) continue;
                foreach ($rooms as $room) {
                    $conflict=query("SELECT MaSuatChieu FROM suatchieu WHERE MaPhong=? AND TrangThai<>'DaHuy' AND ThoiGianBatDau<? AND ThoiGianKetThuc>? LIMIT 1",[$room['MaPhong'],$end->modify('+15 minutes')->format('Y-m-d H:i:s'),$start->modify('-15 minutes')->format('Y-m-d H:i:s')])->fetchColumn();
                    if ($conflict) continue;
                    query("INSERT INTO suatchieu(MaPhim,MaPhong,ThoiGianBatDau,ThoiGianKetThuc,GiaVe,TrangThai) VALUES (?,?,?,?,?,'MoBan')",[$movie['MaPhim'],$room['MaPhong'],$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s'),$price]);
                    $id=$pdo->lastInsertId();
                    logAudit('create','suatchieu',$id,'Thêm suất mẫu: '.$movie['TenPhim'].' · '.$room['TenPhong'].' · '.$start->format('d/m/Y H:i').' · Giá '.money($price),['MaTaiKhoan'=>null,'TenDangNhap'=>'Nhập suất chiếu mẫu (CLI)','VaiTro'=>'QuanTriVien']);
                    $added[]=['movie'=>$movie['TenPhim'],'room'=>$room['TenPhong'],'start'=>$start->format('Y-m-d H:i'),'end'=>$end->format('Y-m-d H:i')];
                    $counts[$movie['MaPhim']]++;$scheduled=true;
                    break 2;
                }
            }
        }
        if (!$scheduled) throw new RuntimeException('Không xếp được suất cho '.$movie['TenPhim'].' trong 30 ngày tới.');
    }
    $pdo->commit();
    $days=[];foreach ($added as $show) {$day=substr($show['start'],0,10);$days[$day]=($days[$day]??0)+1;}
    ksort($days);
    echo json_encode(['added'=>count($added),'movie_count'=>count($movies),'price'=>$price,'dates'=>$days,'target_shows_per_movie'=>$target],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT),PHP_EOL;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);
}
