<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../db.php';
$migrationConfig = require __DIR__ . '/../includes/config.php';
$pdo->exec('SET time_zone = '.$pdo->quote($migrationConfig['sql_timezone']));
$locked = false;
try {
    $locked = (bool)$pdo->query("SELECT GET_LOCK('quanlyrapphim_schema_migrations',10)")->fetchColumn();
    if (!$locked) throw new RuntimeException('Another migration is running.');
    $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (TenFile VARCHAR(150) PRIMARY KEY, Checksum CHAR(64) NOT NULL, ApDungLuc TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
    // The old TenDangNhap migration drops legacy columns and is deliberately manual.
    foreach (require __DIR__ . '/../includes/migrations.php' as $file) {
        $sql = file_get_contents(__DIR__ . '/../' . $file);
        $checksum = hash('sha256',$sql);
        $find = $pdo->prepare('SELECT Checksum FROM schema_migrations WHERE TenFile=?'); $find->execute([$file]);
        $old = $find->fetchColumn();
        if ($old !== false) {
            if (!hash_equals($old,$checksum)) throw new RuntimeException('Applied migration changed: ' . $file);
            echo "Already applied: $file\n"; continue;
        }
        $pdo->exec($sql);
        $save = $pdo->prepare('INSERT INTO schema_migrations(TenFile,Checksum) VALUES (?,?)'); $save->execute([$file,$checksum]);
        echo "Applied: $file\n";
    }
} catch (Throwable $e) { fwrite(STDERR,$e->getMessage()."\n"); exit(1); }
finally { if ($locked) $pdo->query("SELECT RELEASE_LOCK('quanlyrapphim_schema_migrations')"); }
