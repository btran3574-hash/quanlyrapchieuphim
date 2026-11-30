<?php
require __DIR__.'/admin_app.php';
$currentPage='ve';
require_once APP_ROOT.'/services/ticket_deletion.php';
$error='';$plan=null;
if ($_SERVER['REQUEST_METHOD']!=='POST') redirect('ve.php');
checkCsrf();
try {
    $action=input('action');
    if ($action==='preview') {
        unset($_SESSION['ticket_delete_pending']);
        $ids=deletionTicketIds(input('single_id')!==''?[input('single_id')]:($_POST['ids']??[]));
        $plan=ticketDeletionPlan($ids);
        $_SESSION['ticket_delete_pending']=['ids'=>$ids,'snapshot'=>$plan['snapshot'],'token'=>bin2hex(random_bytes(24)),'owner'=>(int)$adminUser['MaTaiKhoan'],'expires'=>time()+600];
    } elseif ($action==='confirm') {
        $pending=$_SESSION['ticket_delete_pending']??null;
        if (!$pending || $pending['owner']!==(int)$adminUser['MaTaiKhoan'] || $pending['expires']<time() || !hash_equals($pending['token'],input('delete_token'))) throw new RuntimeException('Phiên xác nhận không còn hợp lệ. Vui lòng chọn lại vé.');
        if (input('confirmation')!=='XOA VE') {
            $plan=ticketDeletionPlan($pending['ids']);
            throw new RuntimeException('Nhập đúng XOA VE để xác nhận xóa vĩnh viễn.');
        }
        set_time_limit(120);
        $result=deleteTicketsPermanently($adminUser,$pending['ids'],$pending['snapshot']);
        unset($_SESSION['ticket_delete_pending']);
        flash('Đã xóa '.$result['count'].' vé và dữ liệu đi kèm. Bản dự phòng: '.$result['backup'].'. Tải tại Cài đặt → Sao lưu & khôi phục.');
        redirect('ve.php');
    } else throw new RuntimeException('Thao tác không hợp lệ.');
} catch (Throwable $e) {$error=errorMessage($e);}
adminPageHead('Xác nhận xóa vé');
require APP_ROOT.'/views/admin/ticket_deletion.php';
