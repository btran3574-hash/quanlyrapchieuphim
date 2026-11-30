<div class="admin-content commerce-admin">
<div class="page-header"><div><h1>Mã giảm giá</h1><p class="muted">Quản lý ưu đãi và giới hạn sử dụng cho từng chương trình.</p></div></div>
<?php showError($error); ?>
<section class="card">
  <h2><?= !empty($edit['id'])?'Sửa mã giảm giá':'Thêm mã giảm giá' ?></h2>
  <form method="post"><?php csrf(); ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= h($edit['id']??'') ?>">
    <div class="grid grid-2">
      <?php field('Ma','Mã ưu đãi',$edit['Ma']??'');field('Ten','Tên chương trình',$edit['Ten']??''); ?>
      <?php selectField('Kieu','Cách giảm',['PhanTram'=>'Phần trăm','SoTien'=>'Số tiền cố định'],$edit['Kieu']??'PhanTram');field('GiaTri','Giá trị (% hoặc đ)',$edit['GiaTri']??10,'number'); ?>
      <?php field('GiamToiDa','Giảm tối đa (đ; 0 = không giới hạn với mã %)',$edit['GiamToiDa']??0,'number');field('DonToiThieu','Tổng đơn tối thiểu (đ)',$edit['DonToiThieu']??0,'number'); ?>
      <?php selectField('PhamVi','Áp dụng cho',['TatCa'=>'Toàn đơn','Ve'=>'Vé xem phim','BongNuoc'=>'Bỏng nước'],$edit['PhamVi']??'TatCa');selectField('HoatDong','Trạng thái',['1'=>'Đang bật','0'=>'Đã tắt'],(string)($edit['HoatDong']??1)); ?>
      <?php field('BatDau','Bắt đầu',isset($edit['BatDau'])?date('Y-m-d\TH:i',strtotime($edit['BatDau'])):date('Y-m-d\TH:i'),'datetime-local');field('KetThuc','Kết thúc',isset($edit['KetThuc'])?date('Y-m-d\TH:i',strtotime($edit['KetThuc'])):date('Y-m-d\TH:i',strtotime('+30 days')),'datetime-local'); ?>
      <?php field('TongLuot','Tổng lượt sử dụng',$edit['TongLuot']??100,'number');field('MoiTaiKhoan','Số lượt mỗi tài khoản',$edit['MoiTaiKhoan']??1,'number'); ?>
    </div>
    <p class="muted">Mỗi đơn dùng một mã. Chỉ tính lượt khi thanh toán thành công; mã được kiểm tra lại lúc thanh toán. Khách mua tại quầy cần chọn tài khoản để dùng mã.</p>
    <button class="btn btn-accent">Lưu mã giảm giá</button> <a href="khuyenmai.php" class="btn btn-ghost">Tạo mới</a>
  </form>
</section>
<section class="card">
  <h2>Danh sách mã <span class="commerce-count"><?= (int)$pager['total'] ?></span></h2>
  <form method="get" class="commerce-toolbar"><div class="form-group"><label for="couponSearch">Tìm mã giảm giá</label><input id="couponSearch" name="q" value="<?= h($q) ?>" placeholder="Nhập mã hoặc tên chương trình…"></div><button class="btn btn-ghost">Tìm kiếm</button></form>
  <div class="table-wrap"><table class="data-table commerce-table"><thead><tr><th>Mã / Chương trình</th><th>Ưu đãi</th><th>Hiệu lực</th><th>Lượt dùng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
    <?php foreach ($coupons as $c): ?><tr><td><strong><?= h($c['Ma']) ?></strong><br><?= h($c['Ten']) ?></td><td><?= $c['Kieu']==='PhanTram'?(int)$c['GiaTri'].'%':money($c['GiaTri']) ?><br><?= h(['TatCa'=>'Toàn đơn','Ve'=>'Vé','BongNuoc'=>'Bỏng nước'][$c['PhamVi']]??'') ?></td><td><?= h($c['BatDau']) ?><br><?= h($c['KetThuc']) ?></td><td><?= (int)$c['DaDung'] ?> / <?= (int)$c['TongLuot'] ?></td><td><span class="badge <?= $c['HoatDong']?'badge-ok':'badge-info' ?>"><?= !$c['HoatDong']?'Đã tắt':($c['KetThuc']<date('Y-m-d H:i:s')?'Hết hạn':($c['BatDau']>date('Y-m-d H:i:s')?'Chưa bắt đầu':'Đang bật')) ?></span></td><td><div class="commerce-actions"><a class="btn btn-ghost btn-sm" href="khuyenmai.php?sua=<?= (int)$c['MaGiamGia'] ?>">Sửa</a>
    <?php if (!$c['SoDon']): ?><form method="post" onsubmit="return confirm('Xóa mã giảm giá này?')"><?php csrf(); ?><input type="hidden" name="id" value="<?= (int)$c['MaGiamGia'] ?>"><button class="btn btn-danger btn-sm" name="action" value="delete">Xóa</button></form>
    <?php elseif ($c['HoatDong']): ?><form method="post" onsubmit="return confirm('Tắt mã giảm giá này?')"><?php csrf(); ?><input type="hidden" name="id" value="<?= (int)$c['MaGiamGia'] ?>"><button class="btn btn-ghost btn-sm" name="action" value="archive">Tắt mã</button></form><?php endif; ?></div><?php if ($c['SoDon']): ?><small class="commerce-history">Đã có đơn · Giữ lịch sử</small><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$coupons): ?><tr><td colspan="6">Chưa có mã giảm giá phù hợp.</td></tr><?php endif; ?>
  </tbody></table></div><?php renderPagination($pager); ?>
</section>
</div>
<?php adminPageFoot(); ?>
