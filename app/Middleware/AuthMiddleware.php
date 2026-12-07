<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Flash;
use Flight;

final class AuthMiddleware
{
    public function before(array $params = []): void
    {
        if (Auth::check()) {
            return;
        }

        Flash::error('Veuillez vous connecter pour accéder à cette page.');
        Flight::redirect('/login');
        exit;
    }
}