<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Http;
use App\Core\Paginator;
use App\Services\FournisseurService;

final class FournisseurController extends Controller
{
    public function __construct(private readonly FournisseurService $service)
    {
    }

    public function index(): void
    {
        $filtres = [
            'q' => trim((string) $this->query('q', '')),
            'actif' => (string) $this->query('actif', ''),
        ];

        $tri = (string) $this->query('tri', 'nom');
        $direction = strtoupper((string) $this->query('direction', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        $total = $this->service->compter($filtres);
        $paginator = Paginator::fromRequest($total, 15);

        $this->render('fournisseurs/index', [
            'title' => 'Fournisseurs',
            'fournisseurs' => $this->service->lister(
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
        ]);
    }

    public function create(): void
    {
        $this->render('fournisseurs/create', ['title' => 'Nouveau fournisseur']);
    }

    public function store(): void
    {
        $donnees = $this->donneesFormulaire();
        $erreurs = $this->service->creer($donnees);

        if ($erreurs !== []) {
            Flash::errors($erreurs);
            Flash::old($donnees);
            Flash::error('Veuillez corriger les champs signalés.');
            $this->redirect('/fournisseurs/nouveau');

            return;
        }

        Flash::success('Fournisseur créé avec succès.');
        $this->redirect('/fournisseurs');
    }

    public function show(string $id): void
    {
        $fournisseur = $this->service->trouver((int) $id);

        if ($fournisseur === null) {
            Http::abort(404, 'Fournisseur introuvable.');
        }

        $this->render('fournisseurs/show', [
            'title' => 'Fiche fournisseur',
            'fournisseur' => $fournisseur,
            'produits' => $this->service->produitsAssocies((int) $id),
        ]);
    }

    public function edit(string $id): void
    {
        $fournisseur = $this->service->trouver((int) $id);

        if ($fournisseur === null) {
            Http::abort(404, 'Fournisseur introuvable.');
        }

        $this->render('fournisseurs/edit', [
            'title' => 'Modifier un fournisseur',
            'fournisseur' => $fournisseur,
        ]);
    }

    public function update(string $id): void
    {
        $donnees = $this->donneesFormulaire();
        $erreurs = $this->service->modifier((int) $id, $donnees);

        if ($erreurs !== []) {
            Flash::errors($erreurs);
            Flash::old($donnees);
            Flash::error('Veuillez corriger les champs signalés.');
            $this->redirect('/fournisseurs/' . (int) $id . '/modifier');

            return;
        }

        Flash::success('Fournisseur modifié avec succès.');
        $this->redirect('/fournisseurs/' . (int) $id);
    }

    public function toggle(string $id): void
    {
        $fournisseur = $this->service->trouver((int) $id);

        if ($fournisseur === null) {
            Http::abort(404, 'Fournisseur introuvable.');
        }

        $erreur = $this->service->changerStatut((int) $id, !$fournisseur->actif);

        if ($erreur !== null) {
            Flash::error($erreur);
        } else {
            Flash::success($fournisseur->actif ? 'Fournisseur désactivé.' : 'Fournisseur activé.');
        }

        $this->redirect('/fournisseurs/' . (int) $id);
    }

    public function destroy(string $id): void
    {
        $erreur = $this->service->supprimer((int) $id);

        if ($erreur !== null) {
            Flash::error($erreur);
        } else {
            Flash::success('Fournisseur supprimé. Il est récupérable depuis la corbeille.');
        }

        $this->redirect('/fournisseurs');
    }

    /**
     * @return array<string, mixed>
     */
    private function donneesFormulaire(): array
    {
        return [
            'nom' => (string) $this->input('nom', ''),
            'telephone' => (string) $this->input('telephone', ''),
            'email' => (string) $this->input('email', ''),
            'adresse' => (string) $this->input('adresse', ''),
            'description' => (string) $this->input('description', ''),
            'actif' => (string) $this->input('actif', '0'),
        ];
    }
}