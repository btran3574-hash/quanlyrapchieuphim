<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$_SERVER['REQUEST_METHOD'] = 'GET';
require __DIR__ . '/../app.php';
echo 'Released ' . expireReservations() . " expired reservations.\n";
