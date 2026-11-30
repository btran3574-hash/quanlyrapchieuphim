<?php
require __DIR__ . '/app.php';
require_once __DIR__ . '/services/review_service.php';
$user = currentUser(); $error = ''; $movie = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') { $user = requireLogin(); checkCsrf(); }
try {
    $movieId = positiveInt(input('phim', $_GET));
    $movie = query('SELECT MaPhim,TenPhim,AnhPoster FROM phim WHERE MaPhim=?', [$movieId])->fetch();
    if (!$movie) throw new RuntimeException('Không tìm thấy phim.');
} catch (Throwable $e) { http_response_code(404); $error = errorMessage($e); }
if ($movie && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (input('action') !== 'save') throw new RuntimeException('Thao tác không hợp lệ.');
        saveMovieReview($movieId, $user['MaTaiKhoan'], input('Diem'), input('NoiDung'));
        flash('Đã lưu đánh giá của bạn. Cảm ơn bạn đã chia sẻ trải nghiệm!');
        redirect('danhgia.php?phim=' . $movieId . '#myReview');
    } catch (Throwable $e) { $error = errorMessage($e); }
}
$eligible = $movie && $user && canReviewMovie($movieId, $user['MaTaiKhoan']);
$own = $movie && $user ? query('SELECT * FROM danhgia WHERE MaPhim=? AND MaTaiKhoan=?', [$movieId,$user['MaTaiKhoan']])->fetch() : null;
$stats = $movie ? query('SELECT COUNT(*) AS SoLuot,AVG(Diem) AS DiemTB FROM danhgia WHERE MaPhim=?', [$movieId])->fetch() : ['SoLuot'=>0,'DiemTB'=>null];
$page = filter_var(input('page',$_GET), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
$pages = max(1, (int)ceil($stats['SoLuot'] / 10)); $page = min($pages, $page === false ? 1 : $page); $offset = ($page-1)*10;
$reviews = $movie ? query("SELECT d.Diem,d.NoiDung,d.NgayCapNhat,k.TenDangNhap FROM danhgia d JOIN taikhoan k ON k.MaTaiKhoan=d.MaTaiKhoan WHERE d.MaPhim=? ORDER BY d.NgayCapNhat DESC,d.MaDanhGia DESC LIMIT 10 OFFSET $offset", [$movieId])->fetchAll() : [];
$movieHomeUrl = 'index.php?' . http_build_query(['phim'=>$movieId ?? 0] + (($user['VaiTro'] ?? '') === 'QuanTriVien' ? ['view'=>'live'] : []));
publicHead($movie ? 'Đánh giá · '.$movie['TenPhim'] : 'Không tìm thấy phim');
require APP_ROOT . '/views/public/reviews.php';
