<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Http;

final class AdminMiddleware
{
    public function before(array $params = []): void
    {
        if (!Auth::check()) {
            Http::abort(403, 'Vous devez être connecté.');
        }

        if (!Auth::isAdmin()) {
            Http::abort(403, 'Cette action est réservée à l\'administrateur.');
        }
    }
}