<?php
require __DIR__ . '/admin_app.php';
require_once APP_ROOT . '/services/backup_service.php';
$error='';$preview=null;
try {
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        checkCsrf();
        $action=input('action');
        if ($action==='create' || $action==='download') {
            set_time_limit(120);
            $name=$action==='create'?createBackup($adminUser):input('file');
            $path=backupFilePath($name);
            if ($action==='download') logAudit('backup','database',null,'Tải bản sao lưu '.$name,$adminUser);
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="'.$name.'"');
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
            header('Content-Length: '.filesize($path));
            readfile($path);exit;
        } elseif ($action==='preview') {
            stageRestoreUpload($_FILES['BackupFile']??null,$adminUser);
            redirect('dulieu.php#restorePreview');
        } elseif ($action==='cancel') {
            discardPendingRestore();flash('Đã hủy bước khôi phục. Chưa thay đổi dữ liệu.');redirect('dulieu.php');
        } elseif ($action==='restore') {
            set_time_limit(120);
            $preview=pendingRestorePayload($adminUser);
            if (!$preview || !hash_equals($_SESSION['restore_pending']['token'],input('restore_token')) || input('confirmation')!=='KHOI PHUC') throw new RuntimeException('Nhập đúng KHOI PHUC và xác nhận trên bản kiểm tra hiện tại.');
            $safety=restoreSnapshot($preview,$adminUser);
            discardPendingRestore();
            unset($_SESSION['uid']);
            session_regenerate_id(true);
            $_SESSION['csrf']=bin2hex(random_bytes(32));
            flash('Đã khôi phục dữ liệu. Bản dự phòng: '.$safety.'. Vui lòng đăng nhập bằng tài khoản có trong bản sao lưu.');
            redirect('dangnhap.php');
        } else throw new RuntimeException('Thao tác không hợp lệ.');
    }
    $preview=pendingRestorePayload($adminUser);
} catch (Throwable $e) {$error=errorMessage($e);}
$backups=backupList();
$currentCounts=[];
if ($preview) foreach (backupContract() as $table=>$columns) $currentCounts[$table]=(int)query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
adminPageHead('Sao lưu & khôi phục');
require APP_ROOT . '/views/admin/data.php';
