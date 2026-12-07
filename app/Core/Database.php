<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $root = dirname(__DIR__, 2);
        $configuredPath = $_ENV['DB_PATH'] ?? 'database/stockmanager.sqlite';
        $databasePath = str_starts_with($configuredPath, DIRECTORY_SEPARATOR)
            || preg_match('/^[A-Za-z]:\\\\/', $configuredPath) === 1
            ? $configuredPath
            : $root . DIRECTORY_SEPARATOR . str_replace(
                ['/', '\\'],
                DIRECTORY_SEPARATOR,
                $configuredPath
            );
        $directory = dirname($databasePath);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException("Impossible de créer le répertoire SQLite : {$directory}");
        }

        try {
            self::$connection = new PDO('sqlite:' . $databasePath);
            self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::$connection->exec('PRAGMA foreign_keys = ON');
        } catch (PDOException $exception) {
            throw new RuntimeException('Connexion à la base SQLite impossible.', 0, $exception);
        }

        return self::$connection;
    }
}
