
<div class="admin-content">
  <div class="page-header">
    <h1>Lập lịch chiếu</h1>
    <?php if ($isAdmin): ?><a href="suatchieu.php" class="btn btn-accent">+ Thêm suất chiếu</a><?php endif; ?>
  </div>

  <?php showError($error); ?>
  <?php if ($isAdmin): ?>
  <div class="card" style="margin-bottom:20px">
    <h2 style="margin:0 0 14px"><?= $id ? '✏️ Sửa suất #' . h($id) : '➕ Thêm suất chiếu' ?></h2>
    <form method="post" id="showScheduleForm"><?php csrf(); ?>
      <input type="hidden" name="id" value="<?= h($id) ?>"><input type="hidden" name="action" value="save">
      <div class="grid grid-2">
        <?php selectField('MaPhim','Phim',$movies,input('MaPhim',$data));
              selectField('MaPhong','Phòng',$rooms,input('MaPhong',$data));
        ?>
        <div class="form-group"><label for="showDay">Ngày chiếu</label><input id="showDay" type="date" name="NgayChieu" value="<?= h(input('NgayChieu',$data)) ?>" required></div>
        <div class="form-group"><label for="showStart">Giờ bắt đầu</label><input id="showStart" type="time" name="GioBatDau" value="<?= h(input('GioBatDau',$data)) ?>" required></div>
        <div class="form-group"><label for="showEnd">Giờ kết thúc</label><input id="showEnd" type="time" name="GioKetThuc" value="<?= h(input('GioKetThuc',$data)) ?>" <?= input('TuChinhKetThuc',$data)==='1' ? 'required' : 'readonly' ?>>
          <label class="appearance-check"><input id="manualEnd" type="checkbox" name="TuChinhKetThuc" value="1" <?= input('TuChinhKetThuc',$data)==='1' ? 'checked' : '' ?>> Tự chỉnh giờ kết thúc</label>
        </div>
        <div class="full"><p id="showEndSummary" class="dashboard-note" role="status" data-original-start="<?= h($data['ThoiGianBatDau'] ?? '') ?>" data-original-end="<?= h($data['ThoiGianKetThuc'] ?? '') ?>">Giờ kết thúc tự tính theo thời lượng phim. Nếu qua nửa đêm, ngày kết thúc tự chuyển sang hôm sau. Giờ Việt Nam (UTC+7).</p></div>
        <?php
              field('GiaVe','Giá vé (đồng)',input('GiaVe',$data));
              selectField('TrangThai','Trạng thái',['MoBan'=>'Mở bán','DongBan'=>'Đóng bán','DaHuy'=>'Đã hủy'],input('TrangThai',$data)?:'MoBan');
        ?>
      </div>
      <div class="form-actions">
        <button class="btn btn-accent">💾 Lưu suất chiếu</button>
        <a href="suatchieu.php" class="btn btn-ghost">Hủy</a>
      </div>
    </form>
  </div>

  <?php endif; ?>
  <div class="card">
    <form method="get" class="form-group" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap">
      <div style="flex:1;min-width:180px"><label>Tìm theo tên phim</label><input type="search" name="q" value="<?= h($q) ?>"></div>
      <button class="btn btn-ghost">🔍 Tìm</button>
    </form>
    <div class="table-wrap" style="margin-top:14px"><table class="data-table">
      <thead><tr><th>Mã</th><th>Phim</th><th>Phòng</th><th>Bắt đầu</th><th>Kết thúc</th><th>Giá</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach($rows as $row): ?>
        <tr data-record-id="<?= (int)$row['MaSuatChieu'] ?>"><td><?= h($row['MaSuatChieu']) ?></td>
          <td><strong><?= h($row['TenPhim']) ?></strong></td>
          <td><?= h($row['TenPhong']) ?></td>
          <td><?= h(date('d/m/Y H:i',strtotime($row['ThoiGianBatDau']))) ?></td>
          <td><?= h(date('d/m/Y H:i',strtotime($row['ThoiGianKetThuc']))) ?></td>
          <td><?= money($row['GiaVe']) ?></td>
          <td><span class="badge badge-<?= badgeClass($row['TrangThai']) ?>"><?= h(label($row['TrangThai'])) ?></span></td>
          <td class="actions">
            <?php if ($row['TrangThai']==='MoBan' && $row['ThoiGianBatDau']>date('Y-m-d H:i:s')): ?><a href="datve.php?suat=<?= (int)$row['MaSuatChieu'] ?>" class="btn btn-accent btn-sm">Bán vé</a><?php endif; ?>
            <?php if ($isAdmin): ?>
            <a href="suatchieu.php?sua=<?= h($row['MaSuatChieu']) ?>" class="btn btn-purple btn-sm">✏️</a>
            <form method="post" onsubmit="return confirm('Xóa suất chiếu chưa có vé này?');" style="display:inline"><?php csrf(); ?>
              <input type="hidden" name="id" value="<?= h($row['MaSuatChieu']) ?>"><input type="hidden" name="MaPhong" value="<?= h($row['MaPhong']) ?>"><input type="hidden" name="action" value="delete">
              <button class="btn btn-danger btn-sm">🗑️</button>
            </form>
            <?php endif; ?>
          </td>
        </tr><?php endforeach; ?>
      <?php if(!$rows): ?><tr><td colspan="8" style="text-align:center;color:var(--text-3)">Chưa có suất chiếu.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
<?php renderPagination($pager); ?>
  </div>
</div>
<script type="application/json" id="movieDurations"><?= json_encode($durations,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script>
<script src="<?= h(assetUrl('assets/js/suatchieu.js')) ?>"></script>
<?php adminPageFoot(); ?>
