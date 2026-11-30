
<div class="admin-content">
  <div class="page-header"><div><h1>Gỡ phim</h1><p class="dashboard-note">Kiểm tra dữ liệu liên quan trước khi xác nhận.</p></div><a class="btn btn-ghost" href="phim.php">Quay lại danh sách phim</a></div>
  <?php showError($error); ?>
  <?php if ($plan): $movie = $plan['movie']; ?>
  <section class="card movie-removal-summary"><h2><?= h($movie['TenPhim']) ?></h2><p class="dashboard-note">Trạng thái hiện tại: <?= h(label($movie['TrangThai'])) ?></p><div class="seats-summary"><span><strong><?= count($plan['shows']) ?></strong> suất chiếu</span><span><strong><?= (int)$plan['tickets'] ?></strong> vé</span><span><strong><?= count($plan['blockers']) ?></strong> suất còn vé chưa kết thúc</span></div>
  <?php if ($plan['blockers']): ?>
    <div class="movie-removal-warning" role="alert"><strong>Chưa thể gỡ phim</strong><p>Phim còn vé ở các suất chưa kết thúc. Hãy xử lý vé chờ thanh toán hoặc chờ suất chiếu kết thúc rồi quay lại. Vé đã thanh toán được giữ để đối soát; chức năng này không tự hủy vé hoặc hoàn tiền.</p></div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Suất / Phòng</th><th>Bắt đầu</th><th>Kết thúc</th><th>Vé chờ</th><th>Đã trả tiền</th><th>Xử lý</th></tr></thead><tbody>
    <?php foreach ($plan['blockers'] as $show): ?><tr><td>#<?= (int)$show['MaSuatChieu'] ?> · <?= h($show['TenPhong']) ?></td><td><?= h(date('d/m/Y H:i',strtotime($show['ThoiGianBatDau']))) ?></td><td><?= h(date('d/m/Y H:i',strtotime($show['ThoiGianKetThuc']))) ?></td><td><?= (int)$show['VeCho'] ?></td><td><?= (int)$show['VeDaTra'] ?></td><td><a class="btn btn-ghost btn-sm" href="ve.php?suat=<?= (int)$show['MaSuatChieu'] ?>">Xem vé</a><a class="btn btn-ghost btn-sm" href="suatchieu.php?sua=<?= (int)$show['MaSuatChieu'] ?>">Xem suất</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php else: ?>
    <?php if ($plan['mode'] === 'delete'): ?>
      <h3>Xóa phim này và <?= count($plan['shows']) ?> suất chiếu chưa có vé?</h3><p class="dashboard-note">Phim chưa có vé. Xác nhận sẽ xóa phim, toàn bộ suất chiếu và liên kết thể loại của phim trong một lần. Thao tác này không thể hoàn tác.</p>
    <?php else: ?>
      <h3>Chuyển phim sang Ngừng chiếu?</h3><p class="dashboard-note">Phim sẽ được ẩn khỏi trang khách hàng. Các suất còn mở bán chưa kết thúc sẽ chuyển sang Đóng bán. Thông tin phim, lịch sử suất chiếu, vé, thanh toán và doanh thu được giữ nguyên.</p>
    <?php endif; ?>
    <?php if ($plan['shows']): ?><details class="dashboard-details"><summary>Xem <?= count($plan['shows']) ?> suất chiếu liên quan</summary><div class="table-wrap"><table class="data-table"><thead><tr><th>Suất</th><th>Phòng</th><th>Bắt đầu</th><th>Kết thúc</th><th>Trạng thái</th><th>Vé</th></tr></thead><tbody><?php foreach ($plan['shows'] as $show): ?><tr><td>#<?= (int)$show['MaSuatChieu'] ?></td><td><?= h($show['TenPhong']) ?></td><td><?= h(date('d/m/Y H:i',strtotime($show['ThoiGianBatDau']))) ?></td><td><?= h(date('d/m/Y H:i',strtotime($show['ThoiGianKetThuc']))) ?></td><td><?= h(label($show['TrangThai'])) ?></td><td><?= (int)$show['SoVe'] ?></td></tr><?php endforeach; ?></tbody></table></div></details><?php endif; ?>
    <form method="post" class="form-actions"><?php csrf(); ?><input type="hidden" name="id" value="<?= (int)$movie['MaPhim'] ?>"><input type="hidden" name="action" value="confirm"><input type="hidden" name="mode" value="<?= h($plan['mode']) ?>"><input type="hidden" name="snapshot" value="<?= h($plan['snapshot']) ?>"><button class="btn <?= $plan['mode'] === 'delete' ? 'btn-danger' : 'btn-accent' ?>"><?= $plan['mode'] === 'delete' ? 'Xác nhận xóa phim và '.count($plan['shows']).' suất chiếu' : 'Xác nhận ngừng chiếu' ?></button><a class="btn btn-ghost" href="phim.php">Giữ lại phim</a></form>
  <?php endif; ?>
  </section>
  <?php endif; ?>
</div>
<?php adminPageFoot(); ?>
