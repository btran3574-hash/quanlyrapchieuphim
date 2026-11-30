<?php
require __DIR__ . '/admin_app.php';
require_once APP_ROOT . '/services/admin_queries.php';
require __DIR__ . '/catalog.php';
require_once __DIR__ . '/services/poster_upload.php';
require_once __DIR__ . '/services/movie_removal.php';
$entity = match($entity ?? input('entity', $_GET)) {
    'phim' => 'phim', 'theloai' => 'theloai', 'phong' => 'phong', default => null,
};
if (!isset($catalog[$entity])) { http_response_code(404); exit('Không tìm thấy trang.'); }
$cfg = $catalog[$entity];
$table = $cfg['table']; $pk = $cfg['pk']; $fields = $cfg['fields'];
$error = ''; $id = 0; $data = []; $selectedGenres = [];
$genres = $entity === 'phim' ? query('SELECT MaTheLoai,TenTheLoai FROM theloai ORDER BY TenTheLoai')->fetchAll(PDO::FETCH_KEY_PAIR) : [];

$titleMap = ['phim' => 'Quản lý phim', 'theloai' => 'Quản lý thể loại', 'phong' => 'Quản lý phòng chiếu'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $uploadedPoster = null;
    try {
        $id = input('id') === '0' ? 0 : positiveInt(input('id'));
        $action = input('action');
        if (!in_array($action,['save','delete'],true)) throw new RuntimeException('Thao tác không hợp lệ.');
        if ($entity === 'phim' && $action === 'delete') redirect('gophim.php?id=' . positiveInt($id));
        $pdo->beginTransaction();
        $old = $id ? query("SELECT * FROM $table WHERE $pk=? FOR UPDATE",[$id])->fetch() : null;
        if ($id && !$old) throw new RuntimeException('Dữ liệu không còn tồn tại.');
        if ($action === 'delete') {
            if (!$id) throw new RuntimeException('Thiếu mã cần xóa.');
            query("DELETE FROM $table WHERE $pk=?",[$id]);
        } else {
            $validationFields = $fields;
            if ($entity === 'phim') unset($validationFields['AnhPoster']);
            $data = validateCatalog($validationFields);
            if ($entity === 'phim') {
                if ($old && $old['TrangThai'] !== 'NgungChieu' && $data['TrangThai'] === 'NgungChieu') archiveMovie($id);
                if ($data['NgayKhoiChieu'] && $data['NgayKetThuc'] && $data['NgayKetThuc'] < $data['NgayKhoiChieu']) throw new RuntimeException('Ngày kết thúc phải từ ngày khởi chiếu trở đi.');
                if ($old && query('SELECT COUNT(*) FROM suatchieu WHERE MaPhim=?',[$id])->fetchColumn() &&
                    ($old['ThoiLuong'] != $data['ThoiLuong'] || $old['NgayKhoiChieu'] != $data['NgayKhoiChieu'] || $old['NgayKetThuc'] != $data['NgayKetThuc'])) {
                    throw new RuntimeException('Phim đã có suất chiếu: giữ nguyên thời lượng và khoảng ngày chiếu.');
                }
                $selectedGenres = $_POST['TheLoai'] ?? [];
                if (!is_array($selectedGenres)) throw new RuntimeException('Thể loại không hợp lệ.');
                foreach ($selectedGenres as $genre) { if (!is_string($genre) || !isset($genres[$genre])) throw new RuntimeException('Thể loại không hợp lệ.'); }
                $selectedGenres = array_unique($selectedGenres);
                $uploadedPoster = uploadPoster($_FILES['PosterFile'] ?? null);
                $data['AnhPoster'] = $uploadedPoster ?? ($old['AnhPoster'] ?? null);
            }
            if ($id) {
                $sets = implode(',',array_map(fn($k)=>"$k=?",array_keys($data)));
                query("UPDATE $table SET $sets WHERE $pk=?",array_merge(array_values($data),[$id]));
            } else {
                $columns = implode(',',array_keys($data));
                $marks = implode(',',array_fill(0,count($data),'?'));
                query("INSERT INTO $table ($columns) VALUES ($marks)",array_values($data));
                $id = (int) $pdo->lastInsertId();
            }
            if ($entity === 'phim') {
                query('DELETE FROM phim_theloai WHERE MaPhim=?',[$id]);
                foreach ($selectedGenres as $genre) query('INSERT INTO phim_theloai (MaPhim,MaTheLoai) VALUES (?,?)',[$id,$genre]);
            }
        }
        logAudit($action==='delete'?'delete':($old?'update':'create'),$table,$id,($action==='delete'?'Xóa':'Lưu').' '.$cfg['title'].' #'.$id);
        $pdo->commit(); flash($action === 'delete' ? 'Đã xóa dữ liệu.' : 'Đã lưu dữ liệu.');
        redirect("$entity.php");
    } catch (Throwable $e) {
        $error = errorMessage($e); $data = $_POST;
        if ($entity === 'phim') $data['AnhPoster'] = $old['AnhPoster'] ?? null;
        if ($uploadedPoster !== null) unlink(__DIR__ . '/' . $uploadedPoster);
        if (!is_array($selectedGenres)) $selectedGenres = [];
    }
} elseif (input('sua',$_GET) !== '') {
    try {
        $id = positiveInt(input('sua',$_GET));
        $data = query("SELECT * FROM $table WHERE $pk=?",[$id])->fetch();
        if (!$data) { $id=0; $data=[]; throw new RuntimeException('Không tìm thấy dữ liệu.'); }
        if ($entity === 'phim') $selectedGenres = query('SELECT MaTheLoai FROM phim_theloai WHERE MaPhim=?',[$id])->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) { $error = errorMessage($e); }
}


adminPageHead($titleMap[$entity] ?? 'Quản lý');
$q = input('q',$_GET);

[$rows,$pager] = adminCatalogList($cfg,$q);
require APP_ROOT . '/views/admin/catalog.php';
