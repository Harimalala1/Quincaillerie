<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\DashboardRepository;

final class DashboardService
{
    public function __construct(private readonly DashboardRepository $repository) {}

    /** @return array<string, mixed> */
    public function donnees(): array
    {
        return ['statistiques' => $this->repository->statistiques(), 'alertes' => $this->repository->alertesStock(), 'mouvements' => $this->repository->mouvementsRecents()];
    }
}
