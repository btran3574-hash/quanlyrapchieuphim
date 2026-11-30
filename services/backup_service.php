<?php
require_once __DIR__ . '/database_health.php';
require_once dirname(__DIR__).'/includes/database_lock.php';
const BACKUP_MAX_BYTES=20*1024*1024;
const BACKUP_FILE_PATTERN='/^(manual|before-restore|before-ticket-delete|before-movie-delete)-[0-9]{8}-[0-9]{6}-[a-f0-9]{16}\.json$/D';
function backupKinds() {
    return ['manual'=>'Thủ công','before-restore'=>'Trước khôi phục','before-ticket-delete'=>'Trước xóa vé','before-movie-delete'=>'Trước xóa phim'];
}
function backupContract() {
    $contract=schemaContract();
    // Audit history and migration bookkeeping must survive a business-data restore.
    unset($contract['nhatky']);
    return $contract;
}
function backupDirectory() {
    $directory=APP_ROOT.'/backups';
    if (!is_dir($directory) && !mkdir($directory,0700,true) && !is_dir($directory)) throw new RuntimeException('Không tạo được thư mục sao lưu.');
    if (!is_file($directory.'/.htaccess') && file_put_contents($directory.'/.htaccess',"Require all denied\n")===false) throw new RuntimeException('Không bảo vệ được thư mục sao lưu.');
    return $directory;
}
function snapshotTables($locked=false) {
    global $pdo;
    $tables=[];
    foreach (backupContract() as $name=>$columns) {
        $fields=implode(',',array_map(fn($c)=>'`'.$c.'`',array_keys($columns)));
        $tables[$name]=query("SELECT $fields FROM `$name`".($locked?' FOR UPDATE':''))->fetchAll();
    }
    return $tables;
}
function encodeSnapshot($tables) {
    if (array_sum(array_map('count',$tables))>100000) throw new RuntimeException('Bản sao lưu vượt giới hạn 100.000 bản ghi.');
    $payload=['format'=>'rap-viet-backup','version'=>1,'created_at'=>date('c'),'schema'=>hash('sha256',json_encode(backupContract(),JSON_THROW_ON_ERROR)),'tables'=>$tables];
    $canonical=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $json=json_encode(['payload'=>$payload,'sha256'=>hash('sha256',$canonical)],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    if (strlen($json)>BACKUP_MAX_BYTES) throw new RuntimeException('Bản sao lưu vượt giới hạn 20 MB của công cụ này.');
    return $json;
}
function validateSnapshot($json) {
    if (strlen($json)>BACKUP_MAX_BYTES) throw new RuntimeException('File sao lưu vượt quá 20 MB.');
    try {$file=json_decode($json,true,64,JSON_THROW_ON_ERROR);} catch (JsonException $e) {throw new RuntimeException('File không phải JSON sao lưu hợp lệ.');}
    if (!is_array($file) || !is_array($file['payload']??null) || !is_string($file['sha256']??null)) throw new RuntimeException('File không đúng định dạng sao lưu của hệ thống.');
    $payload=$file['payload'];
    $hash=hash('sha256',json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    if (!hash_equals($hash,$file['sha256'])) throw new RuntimeException('File đã thay đổi hoặc bị hỏng: mã kiểm tra không khớp.');
    $contract=backupContract();
    if (($payload['format']??'')!=='rap-viet-backup' || ($payload['version']??0)!==1 || ($payload['schema']??'')!==hash('sha256',json_encode($contract,JSON_THROW_ON_ERROR))) throw new RuntimeException('Phiên bản hoặc cấu trúc file không khớp với hệ thống hiện tại.');
    if (!is_string($payload['created_at']??null) || strlen($payload['created_at'])>40 || strtotime($payload['created_at'])===false || !is_array($payload['tables']??null) || array_keys($payload['tables'])!==array_keys($contract)) throw new RuntimeException('File thiếu bảng hoặc thông tin sao lưu.');
    $rows=0;
    foreach ($contract as $table=>$columns) {
        $data=$payload['tables'][$table];
        if (!is_array($data) || array_values($data)!==$data) throw new RuntimeException('Dữ liệu bảng '.$table.' không hợp lệ.');
        foreach ($data as $row) {
            if (!is_array($row) || array_keys($row)!==array_keys($columns)) throw new RuntimeException('Các cột trong bảng '.$table.' không hợp lệ.');
            foreach ($row as $value) if ($value!==null && !is_string($value) && !is_int($value) && !is_float($value)) throw new RuntimeException('Giá trị trong bảng '.$table.' không hợp lệ.');
        }
        $rows+=count($data);
    }
    if ($rows>100000) throw new RuntimeException('File vượt giới hạn 100.000 bản ghi.');
    $admins=array_filter($payload['tables']['taikhoan'],fn($u)=>$u['VaiTro']==='QuanTriVien' && $u['TrangThai']==='HoatDong' && is_string($u['MatKhau']) && $u['MatKhau']!=='');
    if (!$admins) throw new RuntimeException('Bản sao lưu phải có ít nhất một quản trị viên đang hoạt động.');
    return $payload;
}
function storeSnapshot($json,$kind='manual') {
    if (!isset(backupKinds()[$kind])) throw new LogicException('Invalid backup kind.');
    $name=$kind.'-'.date('Ymd-His').'-'.bin2hex(random_bytes(8)).'.json';
    $path=backupDirectory().'/'.$name;
    if (file_put_contents($path,$json,LOCK_EX)!==strlen($json)) {
        if (is_file($path)) unlink($path);
        throw new RuntimeException('Không lưu đầy đủ bản sao lưu. Chưa thay đổi dữ liệu.');
    }
    @chmod(backupDirectory().'/'.$name,0600);
    return $name;
}
function createBackup($actor) {
    global $pdo;
    if (($actor['VaiTro']??'')!=='QuanTriVien') throw new RuntimeException('Chỉ quản trị viên được sao lưu dữ liệu.');
    databaseGate();
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
    try {
        $name=storeSnapshot(encodeSnapshot(snapshotTables()));
        logAudit('backup','database',null,'Tạo bản sao lưu '.$name,$actor);
        $pdo->commit();
        return $name;
    } catch (Throwable $e) {if ($pdo->inTransaction()) $pdo->rollBack();throw $e;}
}
function backupFilePath($name) {
    if (!preg_match(BACKUP_FILE_PATTERN,$name)) throw new RuntimeException('Tên bản sao lưu không hợp lệ.');
    $file=backupDirectory().'/'.$name;
    if (!is_file($file) || is_link($file)) throw new RuntimeException('Không tìm thấy bản sao lưu.');
    return $file;
}
function backupList() {
    $files=glob(backupDirectory().'/*.json')?:[];
    $rows=[];
    foreach ($files as $file) {
        if (!preg_match(BACKUP_FILE_PATTERN,basename($file),$matches)) continue;
        $label=backupKinds()[$matches[1]];
        $rows[]=['name'=>basename($file),'size'=>filesize($file),'time'=>filemtime($file),'automatic'=>str_starts_with(basename($file),'before-'),'label'=>$label];
    }
    usort($rows,fn($a,$b)=>$b['time']<=>$a['time'] ?: strcmp($b['name'],$a['name']));
    return array_slice($rows,0,20);
}
function restoreSnapshot($payload,$actor) {
    global $pdo;
    if (($actor['VaiTro']??'')!=='QuanTriVien') throw new RuntimeException('Chỉ quản trị viên được khôi phục dữ liệu.');
    databaseGate(true);
    $version=query("SELECT NoiDung FROM caidatgiaodien WHERE MaCaiDat='system_auth_version'")->fetchColumn()?:'initial';
    if (isset($_SESSION['auth_version']) && $_SESSION['auth_version']!==$version) throw new RuntimeException('Dữ liệu đã thay đổi trong lúc chờ. Vui lòng đăng nhập lại trước khi khôi phục.');
    $tables=array_keys(backupContract());
    foreach ($tables as $table) {
        $status=query('SHOW TABLE STATUS WHERE Name=?',[$table])->fetch();
        if (!$status || $status['Engine']!=='InnoDB') throw new RuntimeException('Khôi phục yêu cầu các bảng sử dụng InnoDB.');
    }
    // Full-range locks also block new rows until this atomic replacement finishes.
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $pdo->beginTransaction();
    try {
        $current=snapshotTables(true);
        $safety=storeSnapshot(encodeSnapshot($current),'before-restore');
        foreach (array_reverse($tables) as $table) query("DELETE FROM `$table`");
        foreach (backupContract() as $table=>$columns) {
            $fields=implode(',',array_map(fn($c)=>'`'.$c.'`',array_keys($columns)));
            $marks=implode(',',array_fill(0,count($columns),'?'));
            $insert=$pdo->prepare("INSERT INTO `$table` ($fields) VALUES ($marks)");
            foreach ($payload['tables'][$table] as $row) $insert->execute(array_values($row));
        }
        $issues=inspectDatabaseValues($pdo);
        if ($issues) throw new RuntimeException('Dữ liệu sao lưu chứa mã trạng thái không hợp lệ. Chưa thay đổi dữ liệu hiện tại.');
        $epoch=bin2hex(random_bytes(32));
        query("INSERT INTO caidatgiaodien(MaCaiDat,NoiDung) VALUES ('system_auth_version',?) ON DUPLICATE KEY UPDATE NoiDung=VALUES(NoiDung)",[$epoch]);
        logAudit('restore','database',null,'Khôi phục bản ngày '.$payload['created_at'].'. Bản dự phòng: '.$safety,$actor);
        $pdo->commit();
        forgetSettingRecord('system_auth_version');
        return $safety;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
function discardPendingRestore() {
    $pending=$_SESSION['restore_pending']??null;
    if ($pending && preg_match('/^stage-[a-f0-9]{32}\.json$/D',$pending['file']??'')) {
        $file=backupDirectory().'/'.$pending['file'];
        if (is_file($file)) unlink($file);
    }
    unset($_SESSION['restore_pending']);
}
function stageRestoreUpload($file,$actor) {
    discardPendingRestore();
    foreach (glob(backupDirectory().'/stage-*.json')?:[] as $stale) if (preg_match('/^stage-[a-f0-9]{32}\.json$/D',basename($stale)) && filemtime($stale)<time()-1800) unlink($stale);
    if (!is_array($file) || ($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']??'')) throw new RuntimeException('Vui lòng chọn file sao lưu JSON hợp lệ, tối đa 20 MB.');
    if (filesize($file['tmp_name'])>BACKUP_MAX_BYTES) throw new RuntimeException('File vượt quá 20 MB.');
    $json=file_get_contents($file['tmp_name']);
    $payload=validateSnapshot($json);
    $token=bin2hex(random_bytes(16));
    $name='stage-'.$token.'.json';
    if (file_put_contents(backupDirectory().'/'.$name,$json,LOCK_EX)===false) throw new RuntimeException('Không lưu được file để kiểm tra.');
    @chmod(backupDirectory().'/'.$name,0600);
    $_SESSION['restore_pending']=['token'=>$token,'file'=>$name,'hash'=>hash('sha256',$json),'owner'=>(int)$actor['MaTaiKhoan'],'expires'=>time()+900];
    return $payload;
}
function pendingRestorePayload($actor) {
    $pending=$_SESSION['restore_pending']??null;
    if (!$pending) return null;
    if ($pending['owner']!==(int)$actor['MaTaiKhoan'] || $pending['expires']<time() || !preg_match('/^stage-[a-f0-9]{32}\.json$/D',$pending['file'])) {
        discardPendingRestore();throw new RuntimeException('Phiên kiểm tra đã hết hạn. Vui lòng chọn lại file.');
    }
    $file=backupDirectory().'/'.$pending['file'];
    if (!is_file($file) || filesize($file)>BACKUP_MAX_BYTES) {discardPendingRestore();throw new RuntimeException('File kiểm tra không còn hợp lệ.');}
    $json=file_get_contents($file);
    if (!hash_equals($pending['hash'],hash('sha256',$json))) {discardPendingRestore();throw new RuntimeException('File kiểm tra đã thay đổi. Vui lòng tải lại file.');}
    return validateSnapshot($json);
}
