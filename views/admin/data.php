<div class="admin-content commerce-admin">
<div class="page-header"><div><h1>Sao lưu & khôi phục</h1><p class="muted">Lưu một bản dữ liệu trước khi chỉnh sửa hoặc chuyển máy.</p></div><a class="btn btn-ghost" href="nhatky.php">Nhật ký thao tác</a></div>
<?php showError($error); ?>
<div class="grid grid-2">
<section class="card"><h2>Tải bản sao lưu</h2><p class="commerce-help">Lưu dữ liệu phim, tài khoản, vé, đơn hàng và cài đặt vào file JSON. Ảnh tải lên cần sao chép riêng thư mục images. File có dữ liệu tài khoản, hãy lưu ở nơi riêng tư.</p>
<form method="post"><?php csrf(); ?><button class="btn btn-accent" name="action" value="create">Tạo và tải bản sao lưu</button></form></section>
<section class="card"><h2>Kiểm tra file khôi phục</h2><p class="commerce-help">Chọn file JSON xuất từ hệ thống, tối đa 20 MB. Bước này chỉ kiểm tra và hiển thị số bản ghi, chưa thay đổi dữ liệu.</p>
<form method="post" enctype="multipart/form-data"><?php csrf(); ?><div class="form-group"><label for="BackupFile">File sao lưu</label><input type="file" id="BackupFile" name="BackupFile" accept="application/json,.json" required></div><button class="btn btn-ghost" name="action" value="preview">Kiểm tra file</button></form></section>
</div>
<?php if ($preview): ?>
<section class="card" id="restorePreview"><h2>Xác nhận khôi phục</h2><p>Bản sao lưu tạo lúc <strong><?= h($preview['created_at']) ?></strong>. Kiểm tra có hiệu lực trong 15 phút.</p><p class="commerce-help">Khôi phục sẽ thay thế dữ liệu ở các bảng dưới đây. Hệ thống tự tạo bản dự phòng trước khi thay thế; nhật ký và lịch sử migration được giữ lại. Sau khi hoàn tất, mọi tài khoản phải đăng nhập lại bằng thông tin trong bản sao lưu.</p>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Bảng</th><th>Hiện tại</th><th>Trong bản sao lưu</th></tr></thead><tbody><?php foreach ($preview['tables'] as $name=>$rows): ?><tr><td><?= h($name) ?></td><td><?= $currentCounts[$name]??0 ?></td><td><?= count($rows) ?></td></tr><?php endforeach; ?></tbody></table></div>
<form method="post" style="margin-top:20px"><?php csrf(); ?><input type="hidden" name="restore_token" value="<?= h($_SESSION['restore_pending']['token']??'') ?>"><div class="form-group"><label for="restoreConfirmation">Nhập KHOI PHUC để xác nhận thay thế dữ liệu</label><input id="restoreConfirmation" name="confirmation" autocomplete="off" required pattern="KHOI PHUC" placeholder="KHOI PHUC"></div><button class="btn btn-danger" name="action" value="restore">Khôi phục dữ liệu</button></form>
<form method="post" style="margin-top:12px"><?php csrf(); ?><button class="btn btn-ghost" name="action" value="cancel">Hủy khôi phục</button></form></section>
<?php endif; ?>
<section class="card"><h2>Bản sao lưu gần đây</h2><p class="commerce-help">Hiển thị tối đa 20 bản gần nhất. Bản tự động được tạo ngay trước mỗi lần khôi phục.</p><div class="table-wrap"><table class="data-table"><thead><tr><th>Thời gian</th><th>Loại</th><th>Dung lượng</th><th>Tên file</th><th></th></tr></thead><tbody>
<?php foreach ($backups as $backup): ?><tr><td><?= h(date('d/m/Y H:i:s',$backup['time'])) ?></td><td><span class="badge <?= $backup['automatic']?'badge-warn':'badge-info' ?>"><?= $backup['automatic']?'Trước khôi phục':'Thủ công' ?></span></td><td><?= number_format($backup['size']/1024,1,',','.') ?> KB</td><td style="overflow-wrap:anywhere"><?= h($backup['name']) ?></td><td><form method="post"><?php csrf(); ?><input type="hidden" name="file" value="<?= h($backup['name']) ?>"><button class="btn btn-ghost btn-sm" name="action" value="download">Tải xuống</button></form></td></tr><?php endforeach; ?>
<?php if (!$backups): ?><tr><td colspan="5">Chưa có bản sao lưu.</td></tr><?php endif; ?></tbody></table></div></section>
</div><?php adminPageFoot(); ?>
