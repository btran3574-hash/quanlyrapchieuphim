
<section style="max-width:720px;margin:0 auto">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px;flex-wrap:wrap;gap:12px">
    <h1 style="margin:0">Hồ sơ của bạn</h1>
    <div class="my-ticket-actions"><a href="vecuatoi.php" class="btn btn-ghost">🎟️ Vé của tôi</a><a href="canhan.php?edit=1" class="btn btn-accent">Chỉnh sửa thông tin</a></div>
  </div>

  <?php showError($error); ?>
  <?php if (input('edit',$_GET) !== ''): ?>
  <section class="card">
    <form method="post"><?php csrf(); ?>
      <div class="grid grid-2">
        <div class="full"><div class="form-group"><label>Tên đăng nhập</label><input value="<?= h($user['TenDangNhap']) ?>" disabled style="background:var(--bg);color:var(--text-3)"></div></div>
        <?php field('Email','Email',$user['Email'] ?? '', 'email'); ?>
        <?php field('MatKhauCu','Mật khẩu hiện tại','','password'); ?>
        <?php field('MatKhauMoi','Mật khẩu mới (để trống nếu giữ nguyên)','','password',false); ?>
        <?php field('XacNhan','Nhập lại mật khẩu mới','','password',false); ?>
      </div>
      <div class="form-actions">
        <button class="btn btn-accent">💾 Lưu thông tin</button>
        <a href="canhan.php" class="btn btn-ghost">Hủy</a>
      </div>
    </form>
  </section>
  <?php else: ?>
  <section class="card">
    <div class="grid grid-2">
      <div><label style="font-size:12px;font-weight:600;color:var(--text-3);text-transform:uppercase;letter-spacing:.5px">Tên đăng nhập</label><p style="font-weight:700;font-size:16px;margin-top:2px"><?= h($user['TenDangNhap']) ?></p></div>
      <div><label style="font-size:12px;font-weight:600;color:var(--text-3);text-transform:uppercase;letter-spacing:.5px">Email</label><p style="font-weight:700;font-size:16px;margin-top:2px"><?= h($user['Email'] ?? '—') ?></p></div>
      <div><label style="font-size:12px;font-weight:600;color:var(--text-3);text-transform:uppercase;letter-spacing:.5px">Vai trò</label><p style="margin-top:2px"><span class="badge badge-<?= badgeClass($user['VaiTro']) ?>"><?= h(label($user['VaiTro'])) ?></span></p></div>
      <div><label style="font-size:12px;font-weight:600;color:var(--text-3);text-transform:uppercase;letter-spacing:.5px">Trạng thái</label><p style="margin-top:2px"><span class="badge badge-<?= $user['TrangThai']=='HoatDong'?'ok':'bad' ?>"><?= h(label($user['TrangThai'])) ?></span></p></div>
      <div><label style="font-size:12px;font-weight:600;color:var(--text-3);text-transform:uppercase;letter-spacing:.5px">Đăng ký vào lúc</label><p style="font-weight:700;font-size:16px;margin-top:2px"><?= h($user['NgayTao'] ?? '—') ?></p></div>
    </div>
  </section>
  <?php endif; ?>
</section>
<?php publicFoot(); ?>
