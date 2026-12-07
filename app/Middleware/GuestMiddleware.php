<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use Flight;

final class GuestMiddleware
{
    public function before(array $params = []): void
    {
        if (!Auth::check()) {
            return;
        }

        Flight::redirect('/');
        exit;
    }
}