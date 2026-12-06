<?php

declare(strict_types=1);

namespace App\Core;

use Flight;

abstract class Controller
{
    protected function render(string $template, array $data = []): void
    {
        Flight::response()
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->write(View::render($template, $data));
    }
}
