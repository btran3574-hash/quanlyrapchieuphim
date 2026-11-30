<?php
function reservationDeadlineSql() {
    $minutes = (int)appConfig('reservation_minutes');
    return "COALESCE(v.HetHanLuc,DATE_ADD(v.ThoiGianDat,INTERVAL $minutes MINUTE))";
}
function reservationDeadline($ticket) {
    return $ticket['HetHanLuc'] ?? date('Y-m-d H:i:s',strtotime($ticket['ThoiGianDat'].' +'.appConfig('reservation_minutes').' minutes'));
}
// Caller holds the show lock, matching booking and payment lock order.
function releaseExpiredShowReservations($showId) {
    global $pdo;
    if (!$pdo->inTransaction()) throw new LogicException('Reservation cleanup requires a transaction.');
    $deadline = reservationDeadlineSql();
    $ids = query("SELECT v.MaVe FROM ve v WHERE v.MaSuatChieu=? AND v.TrangThai='ChoThanhToan' AND $deadline<=NOW() AND NOT EXISTS(SELECT 1 FROM thanhtoan t WHERE t.MaVe=v.MaVe AND t.TrangThai='ThanhCong') ORDER BY v.MaVe FOR UPDATE", [$showId])->fetchAll(PDO::FETCH_COLUMN);
    if (!$ids) return 0;
    $marks = implode(',',array_fill(0,count($ids),'?'));
    query("DELETE FROM thanhtoan WHERE MaVe IN ($marks) AND TrangThai='ThatBai'", $ids);
    query("DELETE FROM ve WHERE MaVe IN ($marks) AND TrangThai='ChoThanhToan'", $ids);
    return count($ids);
}
function expireReservations($showId = null) {
    global $pdo;
    if ($pdo->inTransaction()) throw new LogicException('Use show cleanup within an existing transaction.');
    $deadline = reservationDeadlineSql();
    $params = [];
    $filter = $showId === null ? '' : ' AND v.MaSuatChieu=?';
    if ($showId !== null) $params[] = $showId;
    $shows = query("SELECT DISTINCT v.MaSuatChieu FROM ve v WHERE v.TrangThai='ChoThanhToan' AND $deadline<=NOW() $filter ORDER BY v.MaSuatChieu", $params)->fetchAll(PDO::FETCH_COLUMN);
    $released = 0;
    foreach ($shows as $id) {
        try {
            $pdo->beginTransaction();
            query('SELECT MaSuatChieu FROM suatchieu WHERE MaSuatChieu=? FOR UPDATE',[$id])->fetchColumn();
            $released += releaseExpiredShowReservations($id);
            $pdo->commit();
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    }
    return $released;
}
