<?php
require __DIR__ . '/admin_app.php';
require_once __DIR__ . '/services/movie_removal.php';
expireReservations();
$error = ''; $plan = null; $movieId = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') checkCsrf();
try {
    $movieId = positiveInt(input('id', $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET));
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (input('action') !== 'confirm') throw new RuntimeException('Thao tác không hợp lệ.');
        $_SESSION['movie_removal_message'] = removeMovie($movieId, input('mode'), input('snapshot'));
        redirect('phim.php');
    }
} catch (Throwable $e) { $error = errorMessage($e); }
if ($movieId) {
    try { $plan = movieRemovalPlan($movieId); }
    catch (Throwable $e) { $error = errorMessage($e); http_response_code(404); }
} else http_response_code(400);
$GLOBALS['currentPage'] = 'phim';
adminPageHead('Gỡ phim');
require APP_ROOT . '/views/admin/movie_removal.php';
