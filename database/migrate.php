<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Database;
use Dotenv\Dotenv;

$root = dirname(__DIR__);

Dotenv::createImmutable($root)->safeLoad();

$migrationName = '003_script_base_final.sql';
$migrationPath = __DIR__ . '/migrations/' . $migrationName;

if (!is_file($migrationPath)) {
    throw new RuntimeException("Migration introuvable : {$migrationName}");
}

$database = Database::connection();

// Table de suivi des migrations.
$database->exec("
    CREATE TABLE IF NOT EXISTS schema_migrations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        migration TEXT NOT NULL UNIQUE,
        applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )
");

$checkMigration = $database->prepare("
    SELECT COUNT(*)
    FROM schema_migrations
    WHERE migration = :migration
");
$checkMigration->execute(['migration' => $migrationName]);

if ((int) $checkMigration->fetchColumn() > 0) {
    echo "Migration déjà exécutée : {$migrationName}\n";
    exit(0);
}

// Objets attendus du schéma 003.
$expectedObjects = [
    'utilisateurs'         => 'table',
    'categories'           => 'table',
    'fournisseurs'         => 'table',
    'produits'             => 'table',
    'commandes'            => 'table',
    'lignes_commande'      => 'table',
    'mouvements_stock'     => 'table',
    'parametres_utilisateur' => 'table',
    'journaux_audit'       => 'table',
    'vue_stock'            => 'view',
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

if ($existingCount === count($expectedObjects)) {
    $database->prepare("INSERT INTO schema_migrations (migration) VALUES (:migration)")
        ->execute(['migration' => $migrationName]);

    echo "Structure existante détectée.\n";
    echo "Migration enregistrée sans réexécution : {$migrationName}\n";
    exit(0);
}

if ($existingCount > 0) {
    throw new RuntimeException(
        'Structure SQLite incomplète. Migration interrompue pour éviter '
        . 'de modifier une base existante.'
    );
}

$sql = file_get_contents($migrationPath);

if ($sql === false) {
    throw new RuntimeException("Impossible de lire la migration : {$migrationName}");
}

try {
    $database->beginTransaction();

    $database->exec($sql);

    $database->prepare("INSERT INTO schema_migrations (migration) VALUES (:migration)")
        ->execute(['migration' => $migrationName]);

    $database->commit();

    echo "Migration exécutée avec succès : {$migrationName}\n";
} catch (Throwable $exception) {
    if ($database->inTransaction()) {
        $database->rollBack();
    }

    throw new RuntimeException(
        "Échec de la migration {$migrationName} : " . $exception->getMessage(),
        0,
        $exception
    );
}