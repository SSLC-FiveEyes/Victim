<?php
declare(strict_types=1);
/** Exit 0 only for a freshly migrated database without application records. */
if (PHP_SAPI !== 'cli') { exit(2); }
require_once dirname(__DIR__).'/app/config/database.php';
try {
    $pdo=db();
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        if ($table === 'schema_migrations') { continue; }
        if (!is_string($table) || !preg_match('/^[A-Za-z0-9_]+$/D',$table)) {
            throw new RuntimeException('Unexpected table identifier');
        }
        if ($pdo->query('SELECT 1 FROM `'.$table.'` LIMIT 1')->fetchColumn() !== false) { exit(1); }
    }
    exit(0);
} catch (Throwable $error) {
    fwrite(STDERR, 'Fresh database check failed; guide seeding was not started.'.PHP_EOL);
    exit(2);
}
