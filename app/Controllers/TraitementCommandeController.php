<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Http;
use App\Core\Paginator;
use App\Services\TraitementCommandeService;

final class TraitementCommandeController extends Controller
{
    public function __construct(private readonly TraitementCommandeService $service)
    {
    }

    public function index(): void
    {
        $filtres = [
            'q' => trim((string) $this->query('q', '')),
            'statut' => (string) $this->query('statut', ''),
            'client' => (string) $this->query('client', ''),
            'date_debut' => (string) $this->query('date_debut', ''),
            'date_fin' => (string) $this->query('date_fin', ''),
            'retard' => (string) $this->query('retard', ''),
        ];

        $tri = (string) $this->query('tri', '');
        $direction = strtoupper((string) $this->query('direction', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        $total = $this->service->compter($filtres);
        $paginator = Paginator::fromRequest($total, 15);

        $this->render('traitement_commandes/index', [
            'title' => 'Commandes à traiter',
            'commandes' => $this->service->lister(
                $filtres,
                $tri,
                $direction,
                $paginator->parPage(),
                $paginator->offset()
            ),
            'paginator' => $paginator,
            'filtres' => $filtres,
            'tri' => $tri,
            'direction' => $direction,
            'clients' => $this->service->clientsFiltre(),
        ]);
    }

    public function show(string $id): void
    {
        $detail = $this->service->detail((int) $id);

        if ($detail === null) {
            Http::abort(404, 'Commande introuvable.');
        }

        $this->render('traitement_commandes/show', [
            'title' => 'Commande ' . $detail['commande']->reference,
            'commande' => $detail['commande'],
            'lignes' => $detail['lignes'],
        ]);
    }

    public function confirmer(string $id): void
    {
        $erreur = $this->service->confirmer((int) $id, (int) Auth::id());

        if ($erreur !== null) {
            Flash::error($erreur);
        } else {
            Flash::success('Commande confirmée. Elle peut maintenant être livrée.');
        }

        $this->redirect('/traitement-commandes/' . (int) $id);
    }

    public function livrer(string $id): void
    {
        $erreur = $this->service->livrer((int) $id, (int) Auth::id());

        if ($erreur !== null) {
            Flash::error($erreur);
        } else {
            Flash::success('Commande livrée : les sorties de stock ont été enregistrées.');
        }

        $this->redirect('/traitement-commandes/' . (int) $id);
    }

    public function annuler(string $id): void
    {
        $erreur = $this->service->annuler((int) $id, (int) Auth::id());

        if ($erreur !== null) {
            Flash::error($erreur);
        } else {
            Flash::success('Commande annulée.');
        }

        $this->redirect('/traitement-commandes/' . (int) $id);
    }
}