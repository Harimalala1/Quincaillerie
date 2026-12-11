<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Http;
use App\Core\Paginator;
use App\Services\CategorieService;

final class CategorieController extends Controller
{
    public function __construct(private readonly CategorieService $service)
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

        $this->render('categories/index', [
            'title' => 'Catégories',
            'categories' => $this->service->lister(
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
        // $this->render('categories/create', ['title' => 'Nouvelle catégorie']);

        $this->render('categories/create', [
            'title' => 'Nouvelle catégorie',
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Catégories', 'url' => '/categories'],
                ['label' => 'Nouvelle catégorie'],
            ],
        ]);

    }

    public function store(): void
    {
        $donnees = [
            'nom' => (string) $this->input('nom', ''),
            'description' => (string) $this->input('description', ''),
            'actif' => (string) $this->input('actif', '1'),
        ];

        $erreurs = $this->service->creer($donnees);

        if ($erreurs !== []) {
            Flash::errors($erreurs);
            Flash::old($donnees);
            Flash::error('Veuillez corriger les champs signalés.');
            $this->redirect('/categories/nouvelle');

            return;
        }

        Flash::success('Catégorie créée avec succès.');
        $this->redirect('/categories');
    }

    public function edit(string $id): void
    {
        $categorie = $this->service->trouver((int) $id);

        if ($categorie === null) {
            Http::abort(404, 'Catégorie introuvable.');
        }


        $this->render('categories/edit', [
            'title' => 'Modifier une catégorie',
            'categorie' => $categorie,
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Catégories', 'url' => '/categories'],
                ['label' => 'Modifier : ' . $categorie->nom],
            ],
        ]);

    }

    public function update(string $id): void
    {
        $donnees = [
            'nom' => (string) $this->input('nom', ''),
            'description' => (string) $this->input('description', ''),
            'actif' => (string) $this->input('actif', '0'),
        ];

        $erreurs = $this->service->modifier((int) $id, $donnees);

        if ($erreurs !== []) {
            Flash::errors($erreurs);
            Flash::old($donnees);
            Flash::error('Veuillez corriger les champs signalés.');
            $this->redirect('/categories/' . (int) $id . '/modifier');

            return;
        }

        Flash::success('Catégorie modifiée avec succès.');
        $this->redirect('/categories');
    }

    public function toggle(string $id): void
    {
        $categorie = $this->service->trouver((int) $id);

        if ($categorie === null) {
            Http::abort(404, 'Catégorie introuvable.');
        }

        $erreur = $this->service->changerStatut((int) $id, !$categorie->actif);

        if ($erreur !== null) {
            Flash::error($erreur);
        } else {
            Flash::success($categorie->actif ? 'Catégorie désactivée.' : 'Catégorie activée.');
        }

        $this->redirect('/categories');
    }

    public function destroy(string $id): void
    {
        $erreur = $this->service->supprimer((int) $id);

        if ($erreur !== null) {
            Flash::error($erreur);
        } else {
            Flash::success('Catégorie supprimée. Elle est récupérable depuis la corbeille.');
        }

        $this->redirect('/categories');
    }
}