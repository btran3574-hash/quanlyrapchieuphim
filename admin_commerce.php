<?php
require_once APP_ROOT . '/services/commerce_admin.php';
require_once APP_ROOT . '/services/admin_queries.php';
$commerceConfig=match($commerceEntity) {
    'product'=>['table'=>'sanpham','key'=>'MaSanPham','route'=>'sanpham.php','save'=>'saveConcession','name'=>'sản phẩm','title'=>'Bỏng nước & combo','view'=>'concessions'],
    'coupon'=>['table'=>'magiamgia','key'=>'MaGiamGia','route'=>'khuyenmai.php','save'=>'saveCoupon','name'=>'mã giảm giá','title'=>'Mã giảm giá','view'=>'coupons'],
};
if ($commerceEntity==='product') require_once APP_ROOT . '/services/poster_upload.php';
$error='';$edit=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    checkCsrf();
    $action=input('action')?:'save';
    try {
        if (in_array($action,['delete','archive'],true)) {
            removeCommerceItem($commerceEntity,positiveInt(input('id')),$action==='archive');
            flash($action==='delete'?'Đã xóa '.$commerceConfig['name'].'.':($commerceEntity==='product'?'Đã ngừng bán sản phẩm.':'Đã tắt mã giảm giá.'));
        } elseif ($action==='save') {
            $pdo->beginTransaction();
            $savedId=($commerceConfig['save'])();
            logAudit(input('id')!==''?'update':'create',$commerceConfig['table'],$savedId,$commerceEntity==='product'?'Lưu sản phẩm '.input('TenSanPham').' · Giá '.money(input('Gia')):'Lưu mã giảm giá '.strtoupper(input('Ma')));
            $pdo->commit();
            flash('Đã lưu '.$commerceConfig['name'].'.');
        } else throw new RuntimeException('Thao tác không hợp lệ.');
        redirect($commerceConfig['route']);
    } catch (Throwable $e) {
        $error=errorMessage($e);
        if ($action==='save') $edit=array_filter($_POST,'is_scalar');
    }
} elseif (input('sua',$_GET)!=='') {
    try {
        $edit=query("SELECT *,{$commerceConfig['key']} AS id FROM {$commerceConfig['table']} WHERE {$commerceConfig['key']}=?",[positiveInt(input('sua',$_GET))])->fetch();
        if (!$edit) $error='Không tìm thấy '.$commerceConfig['name'].'.';
    } catch (Throwable $e) {$error=errorMessage($e);}
}
$q=input('q',$_GET);
if ($commerceEntity==='product') {
    [$products,$pager]=pagedSelect('s.*,(SELECT COUNT(*) FROM donhang_sanpham d WHERE d.MaSanPham=s.MaSanPham) AS SoDon',"FROM sanpham s WHERE TenSanPham LIKE ? ESCAPE '!'",[likePattern($q)],'MaSanPham DESC');
} else {
    [$coupons,$pager]=pagedSelect('m.*,(SELECT COUNT(*) FROM donhang d WHERE d.MaGiamGia=m.MaGiamGia) AS SoDon,(SELECT COUNT(*) FROM donhang d JOIN thanhtoan t ON t.MaVe=d.MaVe WHERE d.MaGiamGia=m.MaGiamGia AND t.TrangThai=\'ThanhCong\') AS DaDung',"FROM magiamgia m WHERE m.Ma LIKE ? ESCAPE '!' OR m.Ten LIKE ? ESCAPE '!'",[likePattern($q),likePattern($q)],'m.MaGiamGia DESC');
}
adminPageHead($commerceConfig['title']);
require APP_ROOT . '/views/admin/'.$commerceConfig['view'].'.php';
