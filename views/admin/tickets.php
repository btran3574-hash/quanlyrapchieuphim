
<div class="admin-content">
  <div class="page-header">
    <h1>🎫 Danh sách vé</h1>
    <a href="suatchieu.php" class="btn btn-accent">📋 Chọn suất chiếu</a>
  </div>

  <?php showError($filterError); ?>
  <?php if($showFilter!=='' && $filterError===''): ?><p class="dashboard-note">Đang xem vé của suất #<?= h($showFilter) ?>. <a href="suatchieu.php?sua=<?= h($showFilter) ?>">Xem suất chiếu</a></p><?php endif; ?>
  <div class="card">
    <form method="get" class="form-group" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap">
      <?php if($showFilter!=='' && $filterError===''): ?><input type="hidden" name="suat" value="<?= h($showFilter) ?>"><?php endif; ?>
      <div style="flex:1;min-width:180px"><label>Tìm phim, mã vé, người mua, email hoặc số điện thoại</label><input type="text" name="q" value="<?= h($q) ?>"></div>
      <button class="btn btn-ghost">🔍 Tìm</button>
      <a href="ve.php" class="btn btn-ghost" style="margin-left:auto">Tất cả</a>
    </form>
    <div class="table-wrap" style="margin-top:14px"><table class="data-table">
      <thead><tr><th>#</th><th>Phim</th><th>Suất chiếu</th><th>Phòng / Ghế</th><th>Khách hàng</th><th>Tổng đơn</th><th>Trạng thái</th><th>Chi tiết</th></tr></thead>
      <tbody>
      <?php foreach($rows as $row): ?>
        <tr data-record-id="<?= (int)$row['MaVe'] ?>">
          <td><strong>#<?= h($row['MaVe']) ?></strong></td>
          <td><?= h($row['TenPhim']) ?></td>
          <td><?= h($row['ThoiGianBatDau']) ?></td>
          <td><?= h($row['TenPhong'].' / '.$row['HangGhe'].$row['SoGhe']) ?></td>
          <td><?= h($row['KhachHang']) ?><?php if ($row['SoDienThoaiNguoiMua']): ?><br><small><?= h($row['SoDienThoaiNguoiMua']) ?></small><?php endif; ?><br><small><?= $row['MaKhachHang'] ? 'Có tài khoản' : 'Mua tại quầy' ?></small></td>
          <td><?= money($row['TongDon']??$row['GiaVe']) ?></td>
          <td><span class="badge badge-<?= badgeClass($row['TrangThai']) ?>"><?= h(label($row['TrangThai'])) ?></span></td>
          <td><a href="chitietve.php?id=<?= h($row['MaVe']) ?>" class="btn btn-ghost btn-sm">📄</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if(!$rows): ?><tr><td colspan="8" style="text-align:center;color:var(--text-3)">Chưa có vé phù hợp.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
<?php renderPagination($pager); ?>
  </div>
</div>
<?php adminPageFoot(); ?>
