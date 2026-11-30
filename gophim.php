<?php
require __DIR__ . '/admin_app.php';
require_once __DIR__ . '/services/movie_removal.php';
require_once __DIR__ . '/services/movie_purge.php';
expireReservations();
$error = ''; $plan = null; $purgePlan=null; $movieId = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') checkCsrf();
try {
    $movieId = positiveInt(input('id', $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET));
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (input('action')==='purge') {
            $pending=$_SESSION['movie_purge_pending']??null;
            if (!$pending || $pending['movie']!==$movieId || $pending['owner']!==(int)$adminUser['MaTaiKhoan'] || $pending['expires']<time() || !hash_equals($pending['token'],input('purge_token'))) throw new RuntimeException('Phiên xác nhận đã hết hạn hoặc không hợp lệ. Vui lòng kiểm tra lại phim.');
            set_time_limit(120);
            $result=purgeMovie($adminUser,$movieId,$pending['snapshot'],input('confirm_name'));
            $_SESSION['movie_removal_message']=$result['message'];
        } elseif (input('action')==='confirm') {
            if (input('mode')!=='archive') throw new RuntimeException('Để xóa phim, dùng mục Xóa toàn bộ dữ liệu phim và nhập tên phim xác nhận.');
            $_SESSION['movie_removal_message'] = removeMovie($movieId, input('mode'), input('snapshot'));
        } else throw new RuntimeException('Thao tác không hợp lệ.');
        unset($_SESSION['movie_purge_pending']);
        redirect('phim.php');
    }
} catch (Throwable $e) { $error = errorMessage($e); }
if ($movieId) {
    try {
        $plan = movieRemovalPlan($movieId);
        $purgePlan=moviePurgePlan($movieId);
        $_SESSION['movie_purge_pending']=['movie'=>$movieId,'owner'=>(int)$adminUser['MaTaiKhoan'],'snapshot'=>$purgePlan['snapshot'],'token'=>bin2hex(random_bytes(24)),'expires'=>time()+600];
    }
    catch (Throwable $e) { $error = errorMessage($e); http_response_code(404); }
} else http_response_code(400);
$GLOBALS['currentPage'] = 'phim';
adminPageHead('Gỡ phim');
require APP_ROOT . '/views/admin/movie_removal.php';
