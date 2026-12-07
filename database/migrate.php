<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Database;
use Dotenv\Dotenv;

$root = dirname(__DIR__);

Dotenv::createImmutable($root)->safeLoad();

$migrationName = '001_initial_schema.sql';
$migrationPath = __DIR__ . '/migrations/' . $migrationName;

// Vérifier que le fichier de migration existe.
if (!is_file($migrationPath)) {
    throw new RuntimeException(
        "Migration introuvable : {$migrationName}"
    );
}

$database = Database::connection();

// Créer la table de suivi des migrations.
$database->exec("
    CREATE TABLE IF NOT EXISTS schema_migrations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        migration TEXT NOT NULL UNIQUE,
        applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )
");

// Vérifier si cette migration a déjà été exécutée.
$checkMigration = $database->prepare("
    SELECT COUNT(*)
    FROM schema_migrations
    WHERE migration = :migration
");

$checkMigration->execute([
    'migration' => $migrationName
]);

if ((int) $checkMigration->fetchColumn() > 0) {
    echo "Migration déjà exécutée : {$migrationName}\n";
    exit(0);
}

// Vérifier les éléments principaux de la structure existante.
$expectedObjects = [
    'users' => 'table',
    'categories' => 'table',
    'products' => 'table',
    'stock_movements' => 'table',
    'audit_logs' => 'table',
    'product_stock' => 'view',
];

$checkObject = $database->prepare("
    SELECT type
    FROM sqlite_master
    WHERE name = :name
");

$existingCount = 0;

foreach ($expectedObjects as $name => $type) {
    $checkObject->execute(['name' => $name]);

    if ($checkObject->fetchColumn() === $type) {
        $existingCount++;
    }
}

// Si toute la structure existe, enregistrer la migration
// sans la réexécuter.
if ($existingCount === count($expectedObjects)) {
    $insertMigration = $database->prepare("
        INSERT INTO schema_migrations (migration)
        VALUES (:migration)
    ");

    $insertMigration->execute([
        'migration' => $migrationName
    ]);

    echo "Structure existante détectée.\n";
    echo "Migration enregistrée sans réexécution : {$migrationName}\n";

    exit(0);
}

// Si une partie seulement existe, ne rien modifier.
if ($existingCount > 0) {
    throw new RuntimeException(
        "Structure SQLite incomplète. "
        . "Migration interrompue pour éviter de modifier "
        . "une base existante."
    );
}

// Aucune structure existante : exécuter la migration.
$sql = file_get_contents($migrationPath);

if ($sql === false) {
    throw new RuntimeException(
        "Impossible de lire la migration : {$migrationName}"
    );
}

try {
    $database->beginTransaction();

    $database->exec($sql);

    $insertMigration = $database->prepare("
        INSERT INTO schema_migrations (migration)
        VALUES (:migration)
    ");

    $insertMigration->execute([
        'migration' => $migrationName
    ]);

    $database->commit();

    echo "Migration exécutée avec succès : {$migrationName}\n";

} catch (Throwable $exception) {
    if ($database->inTransaction()) {
        $database->rollBack();
    }

    throw new RuntimeException(
        "Échec de la migration {$migrationName} : "
        . $exception->getMessage(),
        0,
        $exception
    );
}

