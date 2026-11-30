<?php
require __DIR__ . '/admin_app.php';
$user = currentUser();
expireReservations();
require_once APP_ROOT . '/services/admin_queries.php';
$q=input('q',$_GET); $showFilter=input('suat',$_GET); $filterError='';
if($showFilter!=='') {
    try { $showFilter=(string)positiveInt($showFilter); }
    catch(Throwable $e) { $filterError=errorMessage($e); http_response_code(400); }
}
[$rows,$pager]=adminTicketList($q,$showFilter,$filterError!=='');

adminPageHead('Quản lý vé');
require APP_ROOT . '/views/admin/tickets.php';
