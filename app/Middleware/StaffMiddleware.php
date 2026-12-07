<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Http;

final class StaffMiddleware
{
    public function before(array $params = []): void
    {
        if (!Auth::check()) {
            Http::abort(403, 'Vous devez être connecté.');
        }

        if (!Auth::isStaff()) {
            Http::abort(403, 'Cette action est réservée aux administrateurs et gestionnaires.');
        }
    }
}