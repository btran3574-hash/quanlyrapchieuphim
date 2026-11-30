<?php
function movieRemovalPlan($movieId) {
    $movie = query('SELECT * FROM phim WHERE MaPhim=?', [$movieId])->fetch();
    if (!$movie) throw new RuntimeException('Phim không còn tồn tại.');
    $shows = query("SELECT s.MaSuatChieu,s.MaPhong,s.ThoiGianBatDau,s.ThoiGianKetThuc,s.TrangThai,r.TenPhong,COUNT(v.MaVe) AS SoVe,COALESCE(SUM(v.TrangThai='ChoThanhToan'),0) AS VeCho,COALESCE(SUM(v.TrangThai IN ('DaThanhToan','DaSuDung')),0) AS VeDaTra FROM suatchieu s JOIN phongchieu r ON r.MaPhong=s.MaPhong LEFT JOIN ve v ON v.MaSuatChieu=s.MaSuatChieu WHERE s.MaPhim=? GROUP BY s.MaSuatChieu,s.MaPhong,s.ThoiGianBatDau,s.ThoiGianKetThuc,s.TrangThai,r.TenPhong ORDER BY s.MaSuatChieu", [$movieId])->fetchAll();
    $ticketCount = array_sum(array_column($shows, 'SoVe'));
    $now = date('Y-m-d H:i:s');
    $blockers = array_values(array_filter($shows, fn($show)=>(int)$show['SoVe'] > 0 && $show['ThoiGianKetThuc'] > $now));
    $mode = $ticketCount ? 'archive' : 'delete';
    $snapshot = hash('sha256', json_encode([$movie['MaPhim'],$movie['TenPhim'],$movie['TrangThai'],$shows,array_column($blockers,'MaSuatChieu')], JSON_THROW_ON_ERROR));
    return ['movie'=>$movie, 'shows'=>$shows, 'tickets'=>$ticketCount, 'blockers'=>$blockers, 'mode'=>$mode, 'snapshot'=>$snapshot];
}
function archiveMovie($movieId) {
    $plan = movieRemovalPlan($movieId);
    if ($plan['blockers']) throw new RuntimeException('Phim còn vé ở suất chưa kết thúc, chưa thể ngừng chiếu. Mở “Gỡ phim” để xem danh sách suất cần xử lý.');
    query("UPDATE phim SET TrangThai='NgungChieu' WHERE MaPhim=?", [$movieId]);
    query("UPDATE suatchieu SET TrangThai='DongBan' WHERE MaPhim=? AND TrangThai='MoBan' AND ThoiGianKetThuc>NOW()", [$movieId]);
}
function removeMovie($movieId, $mode, $snapshot) {
    global $pdo;
    // Check the current dependencies again while locked; never act on stale counts.
    for ($attempt = 0; $attempt < 3; $attempt++) {
        try {
            $pdo->beginTransaction();
            $movie = query('SELECT MaPhim FROM phim WHERE MaPhim=? FOR UPDATE', [$movieId])->fetchColumn();
            if (!$movie) throw new RuntimeException('Phim không còn tồn tại.');
            query('SELECT MaSuatChieu FROM suatchieu WHERE MaPhim=? ORDER BY MaSuatChieu FOR UPDATE', [$movieId])->fetchAll();
            $plan = movieRemovalPlan($movieId);
            if ($plan['blockers']) throw new RuntimeException('Phim còn vé ở suất chưa kết thúc. Chưa thay đổi dữ liệu; vui lòng xử lý các suất bên dưới.');
            if ($mode !== $plan['mode'] || !hash_equals($plan['snapshot'], $snapshot)) throw new RuntimeException('Dữ liệu phim, suất chiếu hoặc vé đã thay đổi. Vui lòng kiểm tra thông tin mới bên dưới và xác nhận lại.');
            if ($mode === 'delete') {
                query('DELETE FROM suatchieu WHERE MaPhim=?', [$movieId]);
                query('DELETE FROM phim_theloai WHERE MaPhim=?', [$movieId]);
                query('DELETE FROM phim WHERE MaPhim=?', [$movieId]);
                $message = 'Đã xóa phim “' . $plan['movie']['TenPhim'] . '” và ' . count($plan['shows']) . ' suất chiếu chưa có vé.';
            } else {
                archiveMovie($movieId);
                $message = 'Đã ngừng chiếu phim “' . $plan['movie']['TenPhim'] . '”, ẩn khỏi website và đóng bán các suất còn lại. Lịch sử vé, thanh toán và doanh thu được giữ nguyên.';
            }
            logAudit($mode==='delete'?'delete':'archive','phim',$movieId,$message);
            $pdo->commit();
            return $message;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($e instanceof PDOException && in_array((int)($e->errorInfo[1] ?? 0), [1205,1213], true) && $attempt < 2) continue;
            throw $e;
        }
    }
}
