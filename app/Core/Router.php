<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use App\Controllers\DashboardController;
use App\Middleware\AuthMiddleware;
use App\Repositories\DashboardRepository;
use App\Services\DashboardService;

final class Router
{
    public static function register(PDO $database): void
    {
        $dashboard = new DashboardController(new DashboardService(new DashboardRepository($database)));
        \Flight::route('GET /', [$dashboard, 'index'])->addMiddleware(AuthMiddleware::class);
    }
}
