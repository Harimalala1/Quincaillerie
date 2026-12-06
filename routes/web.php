<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Router;

Router::register(Database::connection());
