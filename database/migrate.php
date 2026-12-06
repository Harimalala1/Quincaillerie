<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

$database = App\Core\Database::connection();
$migration = file_get_contents(__DIR__ . '/migrations/001_initial_schema.sql');

if ($migration === false) {
    throw new RuntimeException('Impossible de lire la migration initiale.');
}

$database->exec($migration);

fwrite(STDOUT, "Base SQLite initialisée.\n");
