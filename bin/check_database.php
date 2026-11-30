<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../db.php';
require_once __DIR__.'/../services/database_health.php';
try {
    $issues=inspectDatabase($pdo);
    if(!$issues) $issues=inspectDatabaseValues($pdo);
    foreach($issues as $issue) echo "ERROR: $issue\n";
    if($issues){echo "Run bin/migrate.php for missing migrations. Review renamed columns in phpMyAdmin before changing code.\n";exit(1);}
    echo "Database schema, column types and performance indexes: OK\n";
} catch(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
