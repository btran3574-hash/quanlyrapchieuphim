<?php
require __DIR__ . '/admin_app.php';
require_once APP_ROOT . '/services/admin_queries.php';
$q=input('q',$_GET);$action=input('action',$_GET);$from=input('tu',$_GET);$to=input('den',$_GET);$error='';
$where=[];$params=[];
if ($q!=='') {$where[]="(TenTaiKhoan LIKE ? ESCAPE '!' OR MoTa LIKE ? ESCAPE '!' OR DoiTuong LIKE ? ESCAPE '!')";array_push($params,likePattern($q),likePattern($q),likePattern($q));}
if ($action!=='') {
    if (isset(auditLabels()[$action])) {$where[]='HanhDong=?';$params[]=$action;}
    else $error='Thao tác lọc không hợp lệ.';
}
foreach (['tu'=>$from,'den'=>$to] as $key=>$date) if ($date!=='' && !validDate($date)) $error='Ngày lọc không hợp lệ.';
if ($from!=='' && $to!=='' && $from>$to) $error='Ngày bắt đầu phải trước ngày kết thúc.';
if ($error==='') {
    if ($from!=='') {$where[]='ThoiGian>=?';$params[]=$from.' 00:00:00';}
    if ($to!=='') {$where[]='ThoiGian<=?';$params[]=$to.' 23:59:59';}
} else $where[]='1=0';
[$logs,$pager]=pagedSelect('*','FROM nhatky'.($where?' WHERE '.implode(' AND ',$where):''),$params,'MaNhatKy DESC');
adminPageHead('Nhật ký thao tác');
require APP_ROOT . '/views/admin/audit.php';
