<?php
require __DIR__ . '/admin_app.php';
$error='';
$data=['TieuDe'=>'','NoiDung'=>'','TrangThai'=>'Nhap'];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    checkCsrf();
    $data=['TieuDe'=>input('TieuDe'),'NoiDung'=>input('NoiDung'),'TrangThai'=>input('TrangThai')];
    try {
        if (input('action')!=='save') throw new RuntimeException('Thao tác không hợp lệ.');
        if ($data['TieuDe']==='' || mb_strlen($data['TieuDe'])>200) throw new RuntimeException('Tiêu đề phải có từ 1 đến 200 ký tự.');
        if ($data['NoiDung']==='' || mb_strlen($data['NoiDung'])>15000) throw new RuntimeException('Nội dung phải có từ 1 đến 15.000 ký tự.');
        if (!in_array($data['TrangThai'],['Nhap','DaDang'],true)) throw new RuntimeException('Trạng thái bài viết không hợp lệ.');
        $pdo->beginTransaction();
        query('INSERT INTO tintuc(TieuDe,NoiDung,TrangThai) VALUES (?,?,?)',array_values($data));
        $id=$pdo->lastInsertId();
        logAudit('create','tintuc',$id,'Thêm bài viết: '.$data['TieuDe']);
        $pdo->commit();
        flash($data['TrangThai']==='DaDang'?'Đã đăng bài viết lên trang Tin tức.':'Đã lưu bản nháp. Bài chưa hiển thị cho khách hàng.');
        redirect('admin_tintuc.php');
    } catch (Throwable $e) {$error=errorMessage($e);}
}

// Lấy tất cả bài viết, gồm cả bản nháp.
$articles = query(
    'SELECT * FROM tintuc ORDER BY MaTinTuc DESC'
)->fetchAll();

adminPageHead('Quản lý tin tức');
?>

<div class="admin-content">
    <?php showError($error); ?>
    <section class="card">
        <h2>Thêm bài viết</h2>
        <form method="post">
            <?php csrf(); ?>
            <input type="hidden" name="action" value="save">
            <div class="form-group">
                <label for="newsTitle">Tiêu đề</label>
                <input id="newsTitle" type="text" name="TieuDe" maxlength="200" value="<?= h($data['TieuDe']) ?>" required>
            </div>
            <div class="form-group">
                <label for="newsContent">Nội dung</label>
                <textarea id="newsContent" name="NoiDung" rows="8" maxlength="15000" style="min-height:200px" required><?= h($data['NoiDung']) ?></textarea>
            </div>
            <div class="form-group">
                <label for="newsStatus">Trạng thái</label>
                <select id="newsStatus" name="TrangThai">
                    <option value="Nhap" <?= $data['TrangThai']==='Nhap'?'selected':'' ?>>Bản nháp</option>
                    <option value="DaDang" <?= $data['TrangThai']==='DaDang'?'selected':'' ?>>Đăng công khai</option>
                </select>
            </div>
            <button type="submit" class="btn btn-accent">Lưu bài viết</button>
            <a href="tintuc.php" class="btn btn-ghost">Xem trang Tin tức</a>
        </form>
    </section>
    <section class="card">
        <h1>Quản lý tin tức</h1>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Tiêu đề</th>
                        <th>Trạng thái</th>
                        <th>Ngày tạo</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($articles as $article): ?>
                        <tr>
                            <td><?= (int)$article['MaTinTuc'] ?></td>
                            <td><?= h($article['TieuDe']) ?></td>
                            <td>
                                <?= $article['TrangThai'] === 'DaDang'
                                    ? 'Đã đăng' : 'Bản nháp' ?>
                            </td>
                            <td><?= h($article['NgayTao']) ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (!$articles): ?>
                        <tr>
                            <td colspan="4">Chưa có bài viết.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php adminPageFoot(); ?>
