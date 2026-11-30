<?php
require __DIR__ . '/admin_app.php';
require_once APP_ROOT . '/services/admin_queries.php';
require_once __DIR__ . '/includes/account_validation.php';
$u = currentUser(); $error=''; $id=0; $data=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    checkCsrf(); $locked=false;
    try {
        $id = input('id') === '0' ? 0 : positiveInt(input('id'));
        $locked = (bool) query("SELECT GET_LOCK('quanlyrapphim_accounts',5)")->fetchColumn();
        if (!$locked) throw new RuntimeException('Tài khoản đang được cập nhật.');
        $pdo->beginTransaction();
        $old = $id ? query('SELECT * FROM taikhoan WHERE MaTaiKhoan=? FOR UPDATE',[$id])->fetch() : null;
        if ($id && !$old) throw new RuntimeException('Tài khoản không tồn tại.');
        $action = input('action');
        if (!in_array($action,['save','delete'],true)) throw new RuntimeException('Thao tác không hợp lệ.');
        if ($id == $u['MaTaiKhoan'] && ($action==='delete' || input('VaiTro')!=='QuanTriVien' || input('TrangThai')!=='HoatDong')) throw new RuntimeException('Không được xóa, khóa hoặc hạ quyền chính bạn.');
        if ($old && $old['VaiTro']=='QuanTriVien' && $old['TrangThai']=='HoatDong' &&
            ($action==='delete' || input('VaiTro')!=='QuanTriVien' || input('TrangThai')!=='HoatDong') &&
            query("SELECT COUNT(*) FROM taikhoan WHERE VaiTro='QuanTriVien' AND TrangThai='HoatDong'")->fetchColumn() <= 1) throw new RuntimeException('Phải giữ ít nhất một quản trị viên.');
        if ($action==='delete') {
            if (!$id) throw new RuntimeException('Thiếu mã tài khoản.');
            query('DELETE FROM taikhoan WHERE MaTaiKhoan=?',[$id]);
        } else {
            $password = is_string($_POST['MatKhau'] ?? null) ? $_POST['MatKhau'] : '';
            $email = input('Email');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Email không hợp lệ.');
            if (!in_array(input('VaiTro'),appConfig('roles'),true) || !in_array(input('TrangThai'),appConfig('statuses.account'),true)) throw new RuntimeException('Vai trò hoặc trạng thái không hợp lệ.');
            $login = input('TenDangNhap');
            validateAccount($login, $email, $password, !$id);
            if (query("SELECT COUNT(*) FROM taikhoan WHERE TenDangNhap=? AND MaTaiKhoan<>?",[$login,$id])->fetchColumn() > 0) throw new RuntimeException('Tên đăng nhập đã được sử dụng.');
            $params=[$login,$email,$password!=='' ? accountPasswordHash($password) : $old['MatKhau'],input('VaiTro'),input('TrangThai')];
            if ($id) { $params[]=$id; query('UPDATE taikhoan SET TenDangNhap=?,Email=?,MatKhau=?,VaiTro=?,TrangThai=? WHERE MaTaiKhoan=?',$params); }
            else query('INSERT INTO taikhoan (TenDangNhap,Email,MatKhau,VaiTro,TrangThai) VALUES (?,?,?,?,?)',$params);
        }
        $auditId=$id?:$pdo->lastInsertId();
        logAudit($action==='delete'?'delete':($old?'update':'create'),'taikhoan',$auditId,($action==='delete'?'Xóa tài khoản #'.$auditId:'Lưu tài khoản '.input('TenDangNhap').' · '.input('VaiTro').' · '.input('TrangThai')));
        $pdo->commit(); flash('Đã cập nhật tài khoản.'); redirect('taikhoan.php');
    } catch(Throwable $e) { $error=errorMessage($e); $data=$_POST; }
    finally { if($locked) query("SELECT RELEASE_LOCK('quanlyrapphim_accounts')"); }
} elseif (input('sua',$_GET)!=='') {
    $data=query('SELECT MaTaiKhoan,TenDangNhap,Email,VaiTro,TrangThai FROM taikhoan WHERE MaTaiKhoan=?',[input('sua',$_GET)])->fetch();
    if($data) $id=$data['MaTaiKhoan']; else { $data=[]; $error='Không tìm thấy tài khoản.'; }
}

$q=input('q',$_GET); 
[$rows,$pager] = adminAccountList($q);
$accountCounts = query('SELECT VaiTro,COUNT(*) AS SoLuong FROM taikhoan GROUP BY VaiTro')->fetchAll(PDO::FETCH_KEY_PAIR);

adminPageHead('Quản lý tài khoản');
require APP_ROOT . '/views/admin/accounts.php';
