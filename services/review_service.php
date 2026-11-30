<?php
function movieReviewEligibilitySql() {
    return "SELECT v.MaVe FROM ve v JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu JOIN thanhtoan t ON t.MaVe=v.MaVe WHERE s.MaPhim=? AND v.MaKhachHang=? AND v.TrangThai IN ('DaThanhToan','DaSuDung') AND t.TrangThai='ThanhCong' LIMIT 1";
}
function canReviewMovie($movieId, $userId) {
    return (bool)query(movieReviewEligibilitySql(), [$movieId,$userId])->fetchColumn();
}
function saveMovieReview($movieId, $userId, $score, $comment) {
    global $pdo;
    $score = filter_var($score, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>5]]);
    if ($score === false) throw new RuntimeException('Vui lòng chọn từ 1 đến 5 sao.');
    if (mb_strlen($comment) > 1000) throw new RuntimeException('Nhận xét tối đa 1.000 ký tự.');
    try {
        $pdo->beginTransaction();
        if (!query(movieReviewEligibilitySql() . ' FOR UPDATE', [$movieId,$userId])->fetchColumn()) throw new RuntimeException('Bạn cần có vé thuộc tài khoản đã thanh toán thành công để đánh giá phim này.');
        query('INSERT INTO danhgia (MaPhim,MaTaiKhoan,Diem,NoiDung) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE Diem=VALUES(Diem),NoiDung=VALUES(NoiDung),NgayCapNhat=CURRENT_TIMESTAMP', [$movieId,$userId,$score,$comment !== '' ? $comment : null]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
