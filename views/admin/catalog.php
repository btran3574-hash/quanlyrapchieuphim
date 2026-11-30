
<div class="admin-content">
  <div class="page-header">
    <h1><?= h($cfg['title']) ?></h1>
    <a href="<?= h($entity) ?>.php" class="btn btn-accent">+ Thêm mới</a>
  </div>

  <?php showError($error); ?>
  <?php if ($entity === 'phim' && isset($_SESSION['movie_removal_message'])): ?><div class="card appearance-success" role="status"><?= h($_SESSION['movie_removal_message']) ?></div><?php unset($_SESSION['movie_removal_message']); endif; ?>
  <div class="card" style="margin-bottom:20px">
    <h2 style="margin:0 0 14px"><?= $id ? '✏️ Sửa #' . h($id) : '➕ Thêm mới' ?></h2>
    <form method="post" enctype="multipart/form-data"><?php csrf(); ?>
      <input type="hidden" name="id" value="<?= h($id) ?>"><input type="hidden" name="action" value="save">
      <div class="grid grid-2">
        <?php foreach ($fields as $key=>$field): [$title,$type,$required] = $field; $value = isset($data[$key]) && is_scalar($data[$key]) ? $data[$key] : '';
            if ($key === 'AnhPoster') { ?>
              <div class="full"><div class="form-group">
                <label for="PosterFile">Ảnh poster</label>
                <input type="file" id="PosterFile" name="PosterFile" accept="image/jpeg,image/png,image/webp">
                <p>Chọn ảnh JPG, PNG hoặc WebP, tối đa 2 MB. Khi sửa phim, không chọn ảnh mới sẽ giữ poster cũ.</p>
                <p id="posterError" role="alert" style="color:var(--danger,#c0392b)"></p>
                <img id="posterPreview" data-current-poster="<?= h($value) ?>" alt="Xem trước poster" style="display:none;width:160px;max-width:100%;max-height:240px;object-fit:contain;border-radius:8px">
              </div></div>
            <?php }
            elseif ($type==='select') { $options=[]; foreach($field[3] as $option) $options[$option]=label($option); selectField($key,$title,$options,$value); }
            elseif ($type==='textarea') { ?><div class="full"><div class="form-group"><label><?= h($title) ?></label><textarea name="<?= h($key) ?>"><?= h($value) ?></textarea></div></div><?php }
            else field($key,$title,$value,$type,$required);
        endforeach; ?>
        <?php if ($entity==='phim'): ?>
          <div class="full"><div class="form-group"><label>Thể loại</label>
            <?php foreach($genres as $gKey=>$gName): ?>
              <label style="display:inline-flex;align-items:center;gap:6px;margin:0 10px 6px 0;font-size:13px;text-transform:none;font-weight:400;color:var(--text-2)">
                <input type="checkbox" name="TheLoai[]" value="<?= h($gKey) ?>" <?= in_array($gKey,$selectedGenres)?'checked':'' ?>> <?= h($gName) ?>
              </label>
            <?php endforeach; ?>
          </div></div>
        <?php endif; ?>
      </div>
      <div class="form-actions">
        <button class="btn btn-accent">💾 Lưu</button>
        <a href="<?= h($entity) ?>.php" class="btn btn-ghost">Hủy</a>
      </div>
    </form>
  </div>

  <div class="card">
    <form method="get" class="form-group" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap">
      <div style="flex:1;min-width:180px">
        <label>Tìm kiếm</label>
        <input type="search" name="q" value="<?= h($q) ?>" placeholder="Tìm theo tên...">
      </div>
      <button class="btn btn-ghost">Tìm kiếm</button>
      <a class="btn btn-ghost" href="<?= h($entity) ?>.php">Làm mới</a>
    </form>
    <div class="table-wrap" style="margin-top:14px"><table class="data-table">
      <thead><tr><th>Mã</th><?php foreach($fields as $key=>$field): if(in_array($key,['MoTa','AnhPoster'],true)) continue; ?><th><?= h($field[0]) ?></th><?php endforeach; ?><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach($rows as $row): ?>
        <tr data-record-id="<?= (int)$row[$pk] ?>"><td><?= h($row[$pk]) ?></td>
          <?php foreach($fields as $key=>$field): if(in_array($key,['MoTa','AnhPoster'],true)) continue; ?>
            <td><?php if ($key === 'TrangThai'): ?><span class="badge badge-<?= badgeClass($row[$key]) ?>"><?= h(label($row[$key])) ?></span><?php else: ?><?= h($key==='MaPhong' ? ($rooms[$row[$key]] ?? $row[$key]) : ($row[$key] ?? '—')) ?><?php endif; ?></td>
          <?php endforeach; ?>
          <td class="actions">
            <?php if ($entity === 'phong'): ?><a href="ghe.php?phong=<?= (int)$row[$pk] ?>" class="btn btn-ghost btn-sm">Sơ đồ ghế</a><?php endif; ?>
            <a href="<?= h($entity) ?>.php?sua=<?= h($row[$pk]) ?>" class="btn btn-purple btn-sm">✏️ Sửa</a>
            <?php if ($entity === 'phim'): ?><a href="gophim.php?id=<?= (int)$row[$pk] ?>" class="btn btn-danger btn-sm">Gỡ phim</a><?php else: ?>
            <form method="post" onsubmit="return confirm('Xóa dữ liệu này?');" style="display:inline"><?php csrf(); ?>
              <input type="hidden" name="id" value="<?= h($row[$pk]) ?>"><input type="hidden" name="action" value="delete">
              <button class="btn btn-danger btn-sm">🗑️</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="10" style="text-align:center;color:var(--text-3)">Chưa có dữ liệu phù hợp.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
<?php renderPagination($pager); ?>
  </div>
</div>
<?php if ($entity === 'phim'): ?>
<script src="<?= h(assetUrl('assets/js/poster_preview.js')) ?>"></script>
<?php endif; ?>
<?php adminPageFoot(); ?>
