<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Auth;

final class ApiStaffMiddleware
{
    public function before(): void
    {
        if (!Auth::check()) {
            Reponse::erreurEtArret('Authentification requise', 401);
        }

        if (!Auth::isStaff()) {
            Reponse::erreurEtArret('Acces reserve au personnel', 403);
        }
    }
}
