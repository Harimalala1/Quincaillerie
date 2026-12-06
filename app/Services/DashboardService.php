<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\DashboardRepository;

final class DashboardService
{
    public function __construct(private readonly DashboardRepository $dashboard)
    {
    }

    public function summary(): array
    {
        return $this->dashboard->summary();
    }

    public function movementChart(): array
    {
        return $this->dashboard->movementChart();
    }
}
