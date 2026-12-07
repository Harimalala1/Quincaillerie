<?php

declare(strict_types=1);

namespace App\Core;

use Flight;

abstract class Controller
{
    protected function render(
        string $template,
        array $data = [],
        string $layout = 'layouts/app'
    ): void {
        Flight::response()
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->write(View::render($template, $data, $layout));
    }

    protected function redirect(string $chemin): void
    {
        Flight::redirect($chemin);
    }

    /**
     * Champ POST.
     */
    protected function input(string $cle, mixed $defaut = null): mixed
    {
        return Flight::request()->data->{$cle} ?? $defaut;
    }

    /**
     * Paramètre de requête GET.
     */
    protected function query(string $cle, mixed $defaut = null): mixed
    {
        return Flight::request()->query->{$cle} ?? $defaut;
    }
}