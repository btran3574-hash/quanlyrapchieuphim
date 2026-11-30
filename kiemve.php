<?php
require __DIR__ . '/admin_app.php';
require_once APP_ROOT . '/services/ticket_service.php';
require_once APP_ROOT . '/services/checkin_service.php';
$error=''; $success=''; $ticket=null; $code='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    checkCsrf();
    $code=input('code');
    try {
        $ticket=findCheckinTicket($code);
        if (input('action')==='checkin') {
            changeTicket($adminUser,(int)$ticket['MaVe'],'checkin');
            $success='Kiểm vé thành công. Mời khách vào rạp.';
            $ticket=findCheckinTicket($code);
        }
    } catch (Throwable $e) {
        $error=errorMessage($e);
    }
}
adminPageHead('Kiểm vé vào rạp');
require APP_ROOT . '/views/admin/checkin.php';
