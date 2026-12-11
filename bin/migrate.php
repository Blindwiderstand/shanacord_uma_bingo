<?php

declare(strict_types=1);

/**
 * Applies the SQL files in migrations/ that haven't been applied yet, in name order.
 *
 * Usage: php bin/migrate.php
 */

use App\Core\Database;
use App\Core\Env;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$pdo = Database::connect(Env::fromFile($root . '/.env'));
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        name        VARCHAR(190) NOT NULL PRIMARY KEY,
        applied_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$applied = array_flip($pdo->query('SELECT name FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN));
$files = glob($root . '/migrations/*.sql') ?: [];
sort($files, SORT_STRING);

$count = 0;
foreach ($files as $file) {
    $name = basename($file);
    if (isset($applied[$name])) {
        continue;
    }
    echo "Applying {$name} ... ";

    // Statements are separated by a semicolon at the end of a line. Comment lines are dropped.
    $sql = (string) preg_replace('/^\s*--.*$/m', '', (string) file_get_contents($file));
    foreach (preg_split('/;\s*$/m', $sql) ?: [] as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
    // MySQL commits table changes immediately, so a failed file has to be fixed by hand; record only full successes.
    $pdo->prepare('INSERT INTO schema_migrations (name) VALUES (?)')->execute([$name]);
    echo "done\n";
    $count++;
}

echo $count === 0 ? "Nothing to do, the database is up to date.\n" : "Applied {$count} migration(s).\n";
