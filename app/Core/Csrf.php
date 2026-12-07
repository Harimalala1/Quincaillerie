<?php

declare(strict_types=1);

namespace App\Core;

use Flight;

final class Csrf
{
    private const CLE = '_csrf_token';

    public static function token(): string
    {
        if (!isset($_SESSION[self::CLE]) || !is_string($_SESSION[self::CLE])) {
            $_SESSION[self::CLE] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::CLE];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="'
            . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verify(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        return hash_equals(self::token(), $token);
    }

    /**
     * À appeler avant l'exécution des routes : bloque toute requête POST
     * dont le jeton ne correspond pas.
     */
    public static function verifyRequest(): void
    {
        $token = $_POST['_token'] ?? null;

        if ($token === null) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        }

        if (!self::verify(is_string($token) ? $token : null)) {
            Flight::halt(419, 'Session expirée. Rechargez la page et réessayez.');
        }
    }
}