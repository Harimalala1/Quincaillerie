<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\DashboardService;

final class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard)
    {
    }

    public function index(): void
    {
        $this->render('dashboard/index', [
            'title' => 'Tableau de bord',
            'stats' => $this->dashboard->summary(),
            'chart' => $this->dashboard->movementChart(),
        ]);
    }
}
