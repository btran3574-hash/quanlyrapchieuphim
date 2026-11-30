<?php
if (PHP_SAPI!=='cli') {http_response_code(404);exit;}
$_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/../app.php';
$movies=json_decode(file_get_contents(__DIR__.'/data/demo_movies.json'),true,32,JSON_THROW_ON_ERROR);
$locked=false;
try {
    $locked=(bool)query("SELECT GET_LOCK('quanlyrapphim_demo_movies',5)")->fetchColumn();
    if (!$locked) throw new RuntimeException('Another movie import is running.');
    $pdo->beginTransaction();
    $added=[];$skipped=[];
    foreach ($movies as $movie) {
        if (query('SELECT MaPhim FROM phim WHERE TenPhim=? FOR UPDATE',[$movie['title']])->fetchColumn()) {$skipped[]=$movie['title'];continue;}
        $poster=$movie['poster']??'';
        if (!preg_match('~^images/posters/demo-[a-z-]+\.(jpg|png|webp)$~D',$poster) || !is_file(APP_ROOT.'/'.$poster) || !getimagesize(APP_ROOT.'/'.$poster)) throw new RuntimeException('Missing or invalid poster: '.$movie['title']);
        query("INSERT INTO phim(TenPhim,MoTa,AnhPoster,ThoiLuong,TrangThai) VALUES (?,?,?,?,'DangChieu')",[$movie['title'],$movie['description'],$poster,$movie['minutes']]);
        $id=$pdo->lastInsertId();
        foreach ($movie['genres'] as $genre) {
            query('INSERT IGNORE INTO theloai(TenTheLoai) VALUES (?)',[$genre]);
            $genreId=query('SELECT MaTheLoai FROM theloai WHERE TenTheLoai=?',[$genre])->fetchColumn();
            query('INSERT INTO phim_theloai(MaPhim,MaTheLoai) VALUES (?,?)',[$id,$genreId]);
        }
        logAudit('create','phim',$id,'Thêm phim mẫu: '.$movie['title'],['MaTaiKhoan'=>null,'TenDangNhap'=>'Nhập phim mẫu (CLI)','VaiTro'=>'QuanTriVien']);
        $added[]=$movie['title'];
    }
    $pdo->commit();
    echo json_encode(['added'=>count($added),'skipped'=>count($skipped),'titles'=>$added],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT),PHP_EOL;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);
} finally {if ($locked) query("SELECT RELEASE_LOCK('quanlyrapphim_demo_movies')");}
