<?php
// Requests share this lock; restore waits until all in-flight requests finish.
function databaseGate($exclusive=false) {
    if (!isset($GLOBALS['DATABASE_GATE_HANDLE'])) {
        $directory=APP_ROOT.'/backups';
        if (!is_dir($directory) && !mkdir($directory,0700,true) && !is_dir($directory)) throw new RuntimeException('Không tạo được thư mục dữ liệu nội bộ.');
        if (!is_file($directory.'/.htaccess') && file_put_contents($directory.'/.htaccess',"Require all denied\n")===false) throw new RuntimeException('Không bảo vệ được thư mục dữ liệu.');
        $handle=fopen($directory.'/.database.lock','c');
        if ($handle===false) throw new RuntimeException('Không mở được khóa dữ liệu.');
        $GLOBALS['DATABASE_GATE_HANDLE']=$handle;
        $GLOBALS['DATABASE_GATE_MODE']=null;
        register_shutdown_function('releaseDatabaseGate');
    }
    $mode=$exclusive?LOCK_EX:LOCK_SH;
    if ($GLOBALS['DATABASE_GATE_MODE']===$mode || $GLOBALS['DATABASE_GATE_MODE']===LOCK_EX) return;
    $handle=$GLOBALS['DATABASE_GATE_HANDLE'];
    if ($GLOBALS['DATABASE_GATE_MODE']!==null) flock($handle,LOCK_UN);
    if (!flock($handle,$mode)) throw new RuntimeException('Không khóa được dữ liệu. Vui lòng thử lại.');
    $GLOBALS['DATABASE_GATE_MODE']=$mode;
}
function releaseDatabaseGate() {
    if (isset($GLOBALS['DATABASE_GATE_HANDLE'])) {
        flock($GLOBALS['DATABASE_GATE_HANDLE'],LOCK_UN);
        fclose($GLOBALS['DATABASE_GATE_HANDLE']);
        unset($GLOBALS['DATABASE_GATE_HANDLE'],$GLOBALS['DATABASE_GATE_MODE']);
    }
}
