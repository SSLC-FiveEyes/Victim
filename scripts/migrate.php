<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/config/database.php';
$pdo = db();
$pdo->exec(file_get_contents(dirname(__DIR__).'/database/schema.sql'));
$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) PRIMARY KEY, applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)');
foreach (glob(dirname(__DIR__).'/database/migrations/*.sql') as $file) {
    $name = basename($file);
    $s=$pdo->prepare('SELECT 1 FROM schema_migrations WHERE version=?'); $s->execute([$name]);
    if (!$s->fetchColumn()) {
        $pdo->exec(file_get_contents($file));
        $s=$pdo->prepare('INSERT INTO schema_migrations(version) VALUES (?)'); $s->execute([$name]);
        echo 'Applied '.$name.PHP_EOL;
    }
}
echo "Schema ready.\n";
