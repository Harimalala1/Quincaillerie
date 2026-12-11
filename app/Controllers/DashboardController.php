<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\DashboardService;

final class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboard
    ) {
    }

    public function index(): void
    {
        $periode = $_GET['periode'] ?? 'mois';

        if (!is_string($periode)) {
            $periode = 'mois';
        }

        $this->render(
            'dashboard/index',
            [
                'title' => 'Tableau de bord',
            ] + $this->dashboard->donnees($periode)
        );
    }
}
