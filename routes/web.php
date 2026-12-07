<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Router;
use App\Controllers\AuthController;
use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;
use App\Services\AuthService;

$auth = new AuthController(new AuthService());

\Flight::route('GET /login', [$auth, 'showLogin'])->addMiddleware(GuestMiddleware::class);
\Flight::route('POST /login', [$auth, 'login'])->addMiddleware(GuestMiddleware::class);
\Flight::route('POST /logout', [$auth, 'logout'])->addMiddleware(AuthMiddleware::class);

Router::register(Database::connection());
