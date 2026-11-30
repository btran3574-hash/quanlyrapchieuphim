
<div class="admin-content">
  <div class="page-header">
    <h1>Quản lý tài khoản</h1>
    <a href="taikhoan.php" class="btn btn-accent">+ Thêm tài khoản</a>
  </div>

  <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:20px">
    <?php foreach (['QuanTriVien'=>'👑 Quản trị viên','NhanVien'=>'👔 Nhân viên','KhachHang'=>'👤 Khách hàng'] as $role=>$label): ?>
      <?php $c = $accountCounts[$role] ?? 0; ?>
      <div class="stat-card"><div class="stat-icon <?= match($role){'QuanTriVien'=>'orange','NhanVien'=>'blue','KhachHang'=>'purple'} ?>"><?= mb_substr($label,0,2) ?></div><div><div class="stat-value"><?= (int)$c ?></div><div class="stat-label"><?= $label ?></div></div></div>
    <?php endforeach; ?>
  </div>

  <?php showError($error); ?>
  <div class="card" style="margin-bottom:20px">
    <h2 style="margin:0 0 14px"><?= $id?'✏️ Sửa tài khoản #'.h($id):'➕ Thêm tài khoản' ?></h2>
    <form method="post"><?php csrf(); ?>
      <input type="hidden" name="id" value="<?= h($id) ?>"><input type="hidden" name="action" value="save">
      <div class="grid grid-2">
        <?php
          field('TenDangNhap','Tên đăng nhập',is_scalar($data['TenDangNhap']??'')?($data['TenDangNhap']??''):'','text',$id===0);
          field('Email','Email',is_scalar($data['Email']??'')?($data['Email']??''):'','email');
          field('MatKhau',$id?'Mật khẩu mới (để trống giữ nguyên)':'Mật khẩu','','password',!$id);
          selectField('VaiTro','Vai trò',['KhachHang'=>'👤 Khách hàng','NhanVien'=>'👔 Nhân viên','QuanTriVien'=>'👑 Quản trị viên'],input('VaiTro',$data)?:'KhachHang');
          selectField('TrangThai','Trạng thái',['HoatDong'=>'✅ Hoạt động','BiKhoa'=>'🔒 Bị khóa'],input('TrangThai',$data)?:'HoatDong');
        ?>
      </div>
      <div class="form-actions">
        <button class="btn btn-accent">💾 Lưu tài khoản</button>
        <a href="taikhoan.php" class="btn btn-ghost">Hủy</a>
      </div>
    </form>
  </div>

  <div class="card">
    <form method="get" class="form-group" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap">
      <div style="flex:1;min-width:180px"><label>Tìm kiếm</label><input type="search" name="q" value="<?= h($q) ?>"></div>
      <button class="btn btn-ghost">🔍 Tìm</button>
    </form>
    <div class="table-wrap" style="margin-top:14px"><table class="data-table">
      <thead><tr><th>Mã</th><th>Tên đăng nhập</th><th>Email</th><th>Vai trò</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach($rows as $row): ?>
        <tr data-record-id="<?= (int)$row['MaTaiKhoan'] ?>">
          <td><?= h($row['MaTaiKhoan']) ?></td>
          <td><strong><?= h($row['TenDangNhap']) ?></strong></td>
          <td><?= h($row['Email']) ?></td>
          <td><span class="badge badge-<?= badgeClass($row['VaiTro']) ?>"><?= h(label($row['VaiTro'])) ?></span></td>
          <td><span class="badge badge-<?= $row['TrangThai']=='HoatDong'?'ok':'bad' ?>"><?= h(label($row['TrangThai'])) ?></span></td>
          <td class="actions">
            <a href="taikhoan.php?sua=<?= h($row['MaTaiKhoan']) ?>" class="btn btn-purple btn-sm">✏️</a>
            <?php if($row['MaTaiKhoan']!=$u['MaTaiKhoan']): ?>
              <form method="post" onsubmit="return confirm('Xóa tài khoản này?');" style="display:inline"><?php csrf(); ?>
                <input type="hidden" name="id" value="<?= h($row['MaTaiKhoan']) ?>"><input type="hidden" name="action" value="delete">
                <button class="btn btn-danger btn-sm">🗑️</button>
              </form>
            <?php endif; ?>
          </td>
        </tr><?php endforeach; ?>
      <?php if(!$rows): ?><tr><td colspan="6" style="text-align:center;color:var(--text-3)">Không có tài khoản phù hợp.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
<?php renderPagination($pager); ?>
  </div>
</div>
<?php adminPageFoot(); ?>
