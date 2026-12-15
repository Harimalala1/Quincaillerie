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

