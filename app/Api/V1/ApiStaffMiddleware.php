<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Auth;

final class ApiStaffMiddleware
{
    public function before(array $params = []): void
    {
        if (!Auth::check()) {
            Reponse::erreur('Authentification requise', 401);
            exit;
        }

        $utilisateur = Auth::user();

        if ($utilisateur === null || !$utilisateur->estEmailVerifie()) {
            Reponse::erreur('Adresse e-mail non vérifiée', 403);
            exit;
        }

        if (!Auth::isStaff()) {
            Reponse::erreur('Accès réservé au personnel', 403);
            exit;
        }
    }
}
