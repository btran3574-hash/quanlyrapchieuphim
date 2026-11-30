<?php
function schemaContract($file = null) {
    $sql=file_get_contents($file ?? dirname(__DIR__).'/schema.sql');
    preg_match_all('/CREATE TABLE IF NOT EXISTS\s+(\w+)\s*\((.*?)\)\s*ENGINE/is',$sql,$tables,PREG_SET_ORDER);
    $contract=[];
    foreach($tables as $table) {
        $columns=[];
        foreach(explode("\n",$table[2]) as $line) {
            if(!preg_match('/^\s*(\w+)\s+(TINYINT|INT|VARCHAR|CHAR|TEXT|DATETIME|DATE|TIMESTAMP|DECIMAL)\b(\([^)]*\))?(\s+UNSIGNED)?/i',$line,$column)) continue;
            $columns[$column[1]]=['type'=>strtolower($column[2].($column[3]??'').($column[4]??''))];
        }
        if(!$columns) throw new RuntimeException('Could not read columns for '.$table[1]);
        $contract[strtolower($table[1])]=$columns;
    }
    if(!$contract) throw new RuntimeException('No schema contract could be read.');
    return $contract;
}
function normalizeDatabaseType($type) {
    return preg_replace('/\s+/','',preg_replace('/\b(tinyint|int)\(\d+\)/i','$1',strtolower($type)));
}
function inspectDatabase($pdo,$contract=null,$checkIndexes=true) {
    $contract=$contract ?? schemaContract();$issues=[];
    $tables=$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach($contract as $table=>$columns) {
        if(!in_array($table,$tables,true)) {$issues[]="Missing table: $table";continue;}
        $safe=str_replace('`','``',$table);
        $actual=array_column($pdo->query("SHOW COLUMNS FROM `$safe`")->fetchAll(),null,'Field');
        foreach($columns as $column=>$spec) {
            if(!isset($actual[$column])) {$issues[]="Missing column: $table.$column";continue;}
            if(normalizeDatabaseType($actual[$column]['Type'])!==normalizeDatabaseType($spec['type'])) $issues[]="Type mismatch: $table.$column (expected {$spec['type']}, got {$actual[$column]['Type']})";
        }
    }
    if($checkIndexes) {
        preg_match_all('/ALTER TABLE (\w+) ADD INDEX IF NOT EXISTS (\w+) \(([^)]+)\)/',file_get_contents(dirname(__DIR__).'/migration_indexes.sql'),$indexes,PREG_SET_ORDER);
        foreach($indexes as [, $table,$name,$columns]) {
            if(!in_array($table,$tables,true)) continue;
            $found=$pdo->query("SHOW INDEX FROM `$table` WHERE Key_name=".$pdo->quote($name))->fetchAll();
            usort($found,fn($a,$b)=>$a['Seq_in_index']<=>$b['Seq_in_index']);
            if(array_column($found,'Column_name')!==array_map('trim',explode(',',$columns))) $issues[]="Missing or incorrect index: $table.$name";
        }
    }
    return $issues;
}
function inspectDatabaseValues($pdo) {
    $config=require dirname(__DIR__).'/includes/config.php';
    $checks=[
        ['taikhoan','VaiTro',$config['roles']],['taikhoan','TrangThai',$config['statuses']['account']],
        ['phim','TrangThai',$config['statuses']['movie']],['phongchieu','TrangThai',$config['statuses']['room']],
        ['ghe','TrangThai',$config['statuses']['seat']],['ghe','LoaiGhe',$config['statuses']['seat_type']],
        ['suatchieu','TrangThai',$config['statuses']['show']],['ve','TrangThai',$config['statuses']['ticket']],
        ['thanhtoan','TrangThai',$config['statuses']['payment']],
        ['sanpham','Loai',['Bong','Nuoc','Combo']],
        ['magiamgia','Kieu',['PhanTram','SoTien']],
        ['magiamgia','PhamVi',['Ve','BongNuoc','TatCa']],
    ];
    $issues=[];
    foreach($checks as [$table,$column,$values]) {
        $marks=implode(',',array_fill(0,count($values),'?'));
        $stmt=$pdo->prepare("SELECT COUNT(*) FROM `$table` WHERE `$column` IS NULL OR BINARY `$column` NOT IN ($marks)");
        $stmt->execute($values);$count=(int)$stmt->fetchColumn();
        if($count) $issues[]="Invalid values: $table.$column ($count rows). Allowed: ".implode(', ',$values);
    }
    return $issues;
}
