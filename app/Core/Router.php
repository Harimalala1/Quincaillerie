<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

final class Router
{
    public static function register(PDO $database): void
    {
        // The dashboard modules are optional until their classes are present.
        // Always send the public entry point to authentication.
        \Flight::route('GET /', function (): void {
            \Flight::redirect('/login');
        });
    }
}
