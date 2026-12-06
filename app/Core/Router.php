<?php

declare(strict_types=1);

namespace App\Core;

use App\Controllers\DashboardController;
use App\Controllers\ProductController;
use App\Repositories\DashboardRepository;
use App\Repositories\ProductRepository;
use App\Services\DashboardService;
use PDO;

final class Router
{
    public static function register(PDO $database): void
    {
        $dashboard = new DashboardController(
            new DashboardService(new DashboardRepository($database))
        );
        $products = new ProductController(new ProductRepository($database));

        \Flight::route('GET /', [$dashboard, 'index']);
        \Flight::route('GET /produits', [$products, 'index']);
        \Flight::route('GET /produits/nouveau', [$products, 'create']);
        \Flight::route('POST /produits', [$products, 'store']);
    }
}
