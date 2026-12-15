<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Database;
use App\Core\Router;

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

date_default_timezone_set('Indian/Antananarivo');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($_ENV['SESSION_NAME'] ?? 'stockeasy_session');
    session_start();
}

Database::connection();

require dirname(__DIR__) . '/routes/web.php';
require dirname(__DIR__) . '/app/Api/routes.php';

Flight::start();
