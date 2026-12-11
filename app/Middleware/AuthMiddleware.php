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
            $this->verifierAdresseEmail();

            return;
        }

        Flash::error('Veuillez vous connecter pour accéder à cette page.');
        Flight::redirect('/login');
        exit;
    }

    /**
     * Accès limité tant que l'adresse e-mail n'est pas vérifiée : seules la
     * page de vérification et la déconnexion restent accessibles.
     */
    private function verifierAdresseEmail(): void
    {
        $utilisateur = Auth::user();

        if ($utilisateur === null || $utilisateur->estEmailVerifie()) {
            return;
        }

        $chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        if (in_array($chemin, ['/verifier-email', '/verifier-email/renvoyer', '/logout'], true)) {
            return;
        }

        Flash::error('Vérifiez votre adresse e-mail pour accéder à cette page.');
        Flight::redirect('/verifier-email');
        exit;
    }
}