<?php
expireReservations();
$from = input('tu', $_GET) ?: date('Y-m-01');
$to = input('den', $_GET) ?: date('Y-m-d');
$error = '';
$daily = $movies = $upcoming = $pending = [];
$revenue = $sold = $shows = $capacity = $occupied = 0;
$ticketGross=$foodGross=$discountTotal=0;
if (!validDate($from) || !validDate($to) || $from > $to) {
    $error = 'Khoảng ngày không hợp lệ.';
} elseif ((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days > 365) {
    $error = 'Vui lòng chọn khoảng thời gian tối đa 366 ngày.';
} else {
    $params = [$from . ' 00:00:00', (new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d') . ' 00:00:00'];
    $paid = "FROM thanhtoan t JOIN ve v ON v.MaVe=t.MaVe JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu JOIN phim p ON p.MaPhim=s.MaPhim LEFT JOIN donhang d ON d.MaVe=v.MaVe WHERE t.TrangThai='ThanhCong' AND t.ThoiGianThanhToan>=? AND t.ThoiGianThanhToan<?";
    $totals = query("SELECT COALESCE(SUM(t.SoTien),0) AS revenue,COUNT(*) AS sold,COALESCE(SUM(v.GiaVe),0) AS ticket_gross,COALESCE(SUM(d.TienBongNuoc),0) AS food_gross,COALESCE(SUM(d.TienGiam),0) AS discount_total $paid", $params)->fetch();
    $revenue = $totals['revenue']; $sold = (int)$totals['sold'];
    $ticketGross=$totals['ticket_gross'];$foodGross=$totals['food_gross'];$discountTotal=$totals['discount_total'];
    $dailyRows = query("SELECT DATE(t.ThoiGianThanhToan) AS day,SUM(t.SoTien) AS revenue,COUNT(*) AS sold $paid GROUP BY DATE(t.ThoiGianThanhToan) ORDER BY day", $params)->fetchAll(PDO::FETCH_UNIQUE);
    for ($day = new DateTimeImmutable($from); $day->format('Y-m-d') <= $to; $day = $day->modify('+1 day')) {
        $key = $day->format('Y-m-d');
        $daily[$key] = $dailyRows[$key] ?? ['revenue'=>0, 'sold'=>0];
    }
    $movies = query("SELECT p.MaPhim,p.TenPhim,p.AnhPoster,COUNT(*) AS SoVe,SUM(t.SoTien) AS DoanhThu $paid GROUP BY p.MaPhim,p.TenPhim,p.AnhPoster ORDER BY SoVe DESC,DoanhThu DESC,p.MaPhim LIMIT 5", $params)->fetchAll();
    $showStats = query("SELECT COUNT(*) AS shows,COALESCE(SUM((SELECT COUNT(*) FROM ghe g WHERE g.MaPhong=s.MaPhong AND (g.TrangThai='SuDung' OR EXISTS (SELECT 1 FROM ve v WHERE v.MaSuatChieu=s.MaSuatChieu AND v.MaGhe=g.MaGhe AND v.TrangThai IN ('DaThanhToan','DaSuDung'))))),0) AS capacity,COALESCE(SUM((SELECT COUNT(*) FROM ve v WHERE v.MaSuatChieu=s.MaSuatChieu AND v.TrangThai IN ('DaThanhToan','DaSuDung'))),0) AS occupied FROM suatchieu s WHERE s.TrangThai<>'DaHuy' AND s.ThoiGianBatDau>=? AND s.ThoiGianBatDau<?", $params)->fetch();
    $shows = (int)$showStats['shows']; $capacity = (int)$showStats['capacity']; $occupied = (int)$showStats['occupied'];
    $upcoming = query("SELECT p.TenPhim,r.TenPhong,s.ThoiGianBatDau,s.TrangThai FROM suatchieu s JOIN phim p ON p.MaPhim=s.MaPhim JOIN phongchieu r ON r.MaPhong=s.MaPhong WHERE s.TrangThai<>'DaHuy' AND s.ThoiGianBatDau>=? AND s.ThoiGianBatDau<? AND s.ThoiGianBatDau>=NOW() ORDER BY s.ThoiGianBatDau,s.MaSuatChieu LIMIT 6", $params)->fetchAll();
    $pending = query("SELECT v.MaVe,p.TenPhim,v.GiaVe,v.ThoiGianDat FROM ve v JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu JOIN phim p ON p.MaPhim=s.MaPhim WHERE v.TrangThai='ChoThanhToan' AND v.ThoiGianDat>=? AND v.ThoiGianDat<? ORDER BY v.ThoiGianDat DESC,v.MaVe DESC LIMIT 6", $params)->fetchAll();
}
$maxRevenue = max([1, ...array_map(fn($row)=>(float)$row['revenue'], $daily)]);
adminPageHead('Dashboard');
require APP_ROOT . '/views/admin/dashboard.php';
