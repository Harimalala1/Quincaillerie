<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Http;

final class ClientMiddleware
{
    public function before(array $params = []): void
    {
        if (!Auth::check()) {
            Http::abort(403, 'Vous devez être connecté.');
        }

        if (!Auth::isClient()) {
            Http::abort(403, 'Cet espace est réservé aux clients.');
        }
    }
}