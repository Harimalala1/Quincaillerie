<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

require dirname(__DIR__) . '/app/Core/Database.php';

$database = App\Core\Database::connection();

echo "=== TABLES ET VUES SQLITE ===\n\n";

$query = $database->query("
    SELECT name, type
    FROM sqlite_master
    WHERE type IN ('table', 'view')
      AND name NOT LIKE 'sqlite_%'
    ORDER BY type, name
");

foreach ($query->fetchAll() as $item) {
    echo strtoupper($item['type']) . " : " . $item['name'] . PHP_EOL;
}

echo "\n=== VERIFICATION DES CLES ETRANGERES ===\n";

echo "Foreign keys : "
    . $database->query('PRAGMA foreign_keys')->fetchColumn()
    . PHP_EOL;


    echo "\n=== MIGRATIONS APPLIQUEES ===\n";

$migrations = $database->query("
    SELECT migration, applied_at
    FROM schema_migrations
");

foreach ($migrations->fetchAll() as $migration) {
    echo $migration['migration']
        . ' - '
        . $migration['applied_at']
        . PHP_EOL;
}