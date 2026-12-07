<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Router;

use App\Controllers\UtilisateurController;
use App\Middleware\AdminMiddleware;
use App\Repositories\UtilisateurRepository;
use App\Services\UtilisateurService;

$utilisateurs = new UtilisateurController(
    new UtilisateurService(new UtilisateurRepository($pdo))
);

Router::register(Database::connection());

\Flight::group('/utilisateurs', function () use ($utilisateurs): void {
    \Flight::route('GET /', [$utilisateurs, 'index']);
    \Flight::route('GET /nouveau', [$utilisateurs, 'create']);
    \Flight::route('POST /', [$utilisateurs, 'store']);
    \Flight::route('GET /@id', [$utilisateurs, 'show']);
    \Flight::route('GET /@id/modifier', [$utilisateurs, 'edit']);
    \Flight::route('POST /@id', [$utilisateurs, 'update']);
    \Flight::route('POST /@id/mot-de-passe', [$utilisateurs, 'changePassword']);
    \Flight::route('POST /@id/statut', [$utilisateurs, 'toggle']);
}, [AdminMiddleware::class]);
