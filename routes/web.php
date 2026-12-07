<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Router;
use App\Controllers\AuthController;
use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;
use App\Services\AuthService;

use App\Controllers\UtilisateurController;
use App\Middleware\AdminMiddleware;
use App\Repositories\UtilisateurRepository;
use App\Services\UtilisateurService;

use App\Controllers\CategorieController;
use App\Middleware\StaffMiddleware;
use App\Repositories\CategorieRepository;
use App\Services\CategorieService;

use App\Controllers\FournisseurController;
use App\Repositories\FournisseurRepository;
use App\Services\FournisseurService;


$auth = new AuthController(new AuthService());
$pdo = Database::connection();

\Flight::route('GET /login', [$auth, 'showLogin'])->addMiddleware(GuestMiddleware::class);
\Flight::route('POST /login', [$auth, 'login'])->addMiddleware(GuestMiddleware::class);
\Flight::route('POST /logout', [$auth, 'logout'])->addMiddleware(AuthMiddleware::class);


$utilisateurs = new UtilisateurController(
    new UtilisateurService(new UtilisateurRepository($pdo))
);

Router::register($pdo);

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


$categories = new CategorieController(
    new CategorieService(new CategorieRepository($pdo))
);

\Flight::group('/categories', function () use ($categories): void {
    \Flight::route('GET /', [$categories, 'index']);
    \Flight::route('GET /nouvelle', [$categories, 'create']);
    \Flight::route('POST /', [$categories, 'store']);
    \Flight::route('GET /@id/modifier', [$categories, 'edit']);
    \Flight::route('POST /@id', [$categories, 'update']);
    \Flight::route('POST /@id/statut', [$categories, 'toggle']);
    \Flight::route('POST /@id/supprimer', [$categories, 'destroy']);
}, [StaffMiddleware::class]);

$fournisseurs = new FournisseurController(
    new FournisseurService(new FournisseurRepository($pdo))
);

\Flight::group('/fournisseurs', function () use ($fournisseurs): void {
    \Flight::route('GET /', [$fournisseurs, 'index']);
    \Flight::route('GET /nouveau', [$fournisseurs, 'create']);
    \Flight::route('POST /', [$fournisseurs, 'store']);
    \Flight::route('GET /@id', [$fournisseurs, 'show']);
    \Flight::route('GET /@id/modifier', [$fournisseurs, 'edit']);
    \Flight::route('POST /@id', [$fournisseurs, 'update']);
    \Flight::route('POST /@id/statut', [$fournisseurs, 'toggle']);
    \Flight::route('POST /@id/supprimer', [$fournisseurs, 'destroy']);
}, [StaffMiddleware::class]);