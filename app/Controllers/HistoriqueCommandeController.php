<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Paginator;
use App\Services\HistoriqueCommandeService;

final class HistoriqueCommandeController extends Controller
{
    public function __construct(
        private readonly HistoriqueCommandeService $service
    ) {
    }

    public function index(): void
    {
        $filtres = $this->service->preparerFiltres([
            'reference' => $this->query('reference', ''),
            'ancien_statut' => $this->query('ancien_statut', ''),
            'nouveau_statut' => $this->query('nouveau_statut', ''),
            'utilisateur_id' => $this->query('utilisateur_id', ''),
            'date_debut' => $this->query('date_debut', ''),
            'date_fin' => $this->query('date_fin', ''),
        ]);

        $paginator = Paginator::fromRequest(
            $this->service->compter($filtres),
            15
        );

        $this->render('historique_commandes/index', [
            'title' => 'Historique des commandes',
            'filtres' => $filtres,
            'paginator' => $paginator,
            'historiques' => $this->service->lister(
                $filtres,
                $paginator->parPage(),
                $paginator->offset()
            ),
            'utilisateurs' => $this->service->listerUtilisateurs(),
        ]);
    }
}
