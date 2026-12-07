<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Messages éphémères (succès, erreur, avertissement), erreurs de validation
 * et anciennes valeurs, stockés en session pour la requête suivante.
 */
final class Flash
{
    private const CLE = '_flash';

    private static ?array $cacheMessages = null;
    private static ?array $cacheErrors = null;
    private static ?array $cacheOld = null;

    public static function success(string $message): void
    {
        self::ajouter('success', $message);
    }

    public static function error(string $message): void
    {
        self::ajouter('danger', $message);
    }

    public static function warning(string $message): void
    {
        self::ajouter('warning', $message);
    }

    public static function info(string $message): void
    {
        self::ajouter('info', $message);
    }

    public static function errors(array $errors): void
    {
        $_SESSION[self::CLE]['errors'] = $errors;
        self::$cacheErrors = $errors;
    }

    public static function old(array $old): void
    {
        $_SESSION[self::CLE]['old'] = $old;
        self::$cacheOld = $old;
    }

    /**
     * @return array<int, array{type: string, message: string}>
     */
    public static function pullMessages(): array
    {
        if (self::$cacheMessages !== null) {
            return self::$cacheMessages;
        }

        $messages = $_SESSION[self::CLE]['messages'] ?? [];
        unset($_SESSION[self::CLE]['messages']);

        return self::$cacheMessages = $messages;
    }

    /**
     * @return array<string, string>
     */
    public static function pullErrors(): array
    {
        if (self::$cacheErrors !== null) {
            return self::$cacheErrors;
        }

        $errors = $_SESSION[self::CLE]['errors'] ?? [];
        unset($_SESSION[self::CLE]['errors']);

        return self::$cacheErrors = $errors;
    }

    public static function pullOld(): array
    {
        if (self::$cacheOld !== null) {
            return self::$cacheOld;
        }

        $old = $_SESSION[self::CLE]['old'] ?? [];
        unset($_SESSION[self::CLE]['old']);

        return self::$cacheOld = $old;
    }

    private static function ajouter(string $type, string $message): void
    {
        $_SESSION[self::CLE]['messages'][] = [
            'type' => $type,
            'message' => $message,
        ];
    }
}