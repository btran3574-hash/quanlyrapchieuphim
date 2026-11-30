
<!DOCTYPE html>
<html lang="vi"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đăng ký · Rạp Việt</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= h(assetUrl('assets/css/style.css')) ?>">
<style id="appearanceTheme"><?= appearanceThemeCss(appearancePublic('colors')) ?></style>
<?php $identity = appearancePublic('identity'); if ($identity['favicon']): ?><link rel="icon" href="<?= h($identity['favicon']) ?>"><?php endif; ?>
</head><body class="public-site">
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-header">
      <div class="auth-icon">🎬</div>
      <h1>Đăng ký tài khoản</h1>
      <p>Vui lòng nhập thông tin đăng ký</p>
    </div>
    <?php if ($error): ?><div style="padding:12px 14px;border-radius:8px;background:var(--bad-soft);color:var(--bad);font-size:13px;margin-bottom:16px"><?= h($error) ?></div><?php endif; ?>
    <form method="post"><?php csrf(); ?>
      <div class="form-group">
        <label>Tên đăng nhập</label>
        <input type="text" name="TenDangNhap" value="<?= h(input('TenDangNhap')) ?>" required>
      </div>
      <div class="form-group">
        <label>Địa chỉ Email</label>
        <input type="email" name="Email" value="<?= h(input('Email')) ?>" required>
      </div>
      <div class="form-group">
        <label>Mật khẩu</label>
        <input type="password" name="MatKhau" required minlength="<?= (int)appConfig('password.min_chars') ?>" maxlength="<?= (int)appConfig('password.max_bytes') ?>" autocomplete="new-password">
      </div>
      <div class="form-group">
        <label>Nhập lại mật khẩu</label>
        <input type="password" name="XacNhan" required>
      </div>
      <button type="submit" class="btn btn-accent" style="width:100%;padding:12px;font-size:14px;font-weight:700;margin-top:8px">ĐĂNG KÝ</button>
    </form>
    <div class="auth-footer">
      Bạn đã có tài khoản? <a href="dangnhap.php">Đăng Nhập</a>
    </div>
  </div>
</div>
</body></html>
