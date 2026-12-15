<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\V1\CommandeControllerV1;
use App\Core\Database;
use App\Core\Http;
use App\Repositories\CommandeRepository;
use Flight;

$pdo = Database::connection();
$commandes = new CommandeRepository($pdo);

$commandeV1 = new CommandeControllerV1($commandes);

Flight::group('/api/v1', function () use ($commandeV1): void {
    Flight::route('GET /commandes', [$commandeV1, 'lister']);
    Flight::route('GET /commandes/@id', [$commandeV1, 'lire']);
}, [ApiStaffMiddleware::class]);

// Erreur 404 et 405 en JSON

Flight::map('notFound', function (): void {
    $chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

    if (str_starts_with($chemin, '/api')) {
        Reponse::erreur('Route introuvable', 404);
        return;
    }

    Http::abort(404);
});

// verbe non autorisé (405)

Flight::map('methodNotFound', function (\Flight\Routing\Route $route): void {
    $chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

    if (str_starts_with($chemin, '/api')) {
        Flight::response()->header('Allow', implode(', ', $route->methods));
        Reponse::erreur('Méthode non autorisée', 405);
        return;
    }

    Http::abort(404);
});

Flight::group('/api/v1', function () use ($commandeV1): void {
    Flight::route('GET /commandes', [$commandeV1, 'lister']);
    Flight::route('GET /commandes/@id', [$commandeV1, 'lire']);
    Flight::route('POST /commandes', [$commandeV1, 'creer']);
    Flight::route('PUT /commandes/@id', [$commandeV1, 'modifier']);
    Flight::route('DELETE /commandes/@id', [$commandeV1, 'supprimer']);
}, [ApiStaffMiddleware::class]);

