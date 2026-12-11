<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\DashboardRepository;

final class DashboardService
{
    public function __construct(
        private readonly DashboardRepository $repository
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function donnees(string $periode = 'mois'): array
    {
        $periodesAutorisees = [
            'jour',
            'semaine',
            'mois',
            'annee',
        ];

        if (!in_array($periode, $periodesAutorisees, true)) {
            $periode = 'mois';
        }

        return [
            'statistiques' => $this->repository->statistiques($periode),
            'alertes' => $this->repository->alertesStock(),
            'mouvements' => $this->repository->mouvementsRecents(),
            'periode' => $periode,
        ];
    }
}
