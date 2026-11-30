
<!DOCTYPE html>
<html lang="vi"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đăng nhập · Rạp Việt</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= h(assetUrl('assets/css/style.css')) ?>">
<style id="appearanceTheme"><?= appearanceThemeCss(appearancePublic('colors')) ?></style>
<?php $identity = appearancePublic('identity'); if ($identity['favicon']): ?><link rel="icon" href="<?= h($identity['favicon']) ?>"><?php endif; ?>
</head><body class="public-site">
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-header">
      <div class="auth-icon">🎬</div>
      <h1>Chào mừng trở lại</h1>
      <p>Đăng nhập để đặt vé hoặc làm việc tại rạp</p>
    </div>
    <?php if ($error): ?><div style="padding:12px 14px;border-radius:8px;background:var(--bad-soft);color:var(--bad);font-size:13px;margin-bottom:16px"><?= h($error) ?></div><?php endif; ?>
    <form method="post"><?php csrf(); ?>
      <div class="form-group">
        <label>Tên đăng nhập</label>
        <input type="text" name="TenDangNhap" value="<?= h(input('TenDangNhap')) ?>" required autofocus>
      </div>
      <div class="form-group">
        <label>Mật khẩu</label>
        <input type="password" name="MatKhau" required>
      </div>
      <button type="submit" class="btn btn-accent" style="width:100%;padding:12px;font-size:14px;font-weight:700;margin-top:8px">ĐĂNG NHẬP</button>
    </form>
    <div class="auth-footer">
      Chưa có tài khoản? <a href="dangky.php">Đăng ký ngay</a>
    </div>
    <?php if (!query("SELECT COUNT(*) FROM taikhoan WHERE VaiTro='QuanTriVien'")->fetchColumn()): ?>
      <div class="auth-footer" style="margin-top:12px;padding-top:12px;border-top:1px solid var(--border)">
        <a href="khoitao.php">Khởi tạo quản trị viên đầu tiên</a>
      </div>
    <?php endif; ?>
  </div>
</div>
</body></html>
