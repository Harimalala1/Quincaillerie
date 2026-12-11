<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Http;
use App\Core\Paginator;
use App\Models\Produit;
use App\Services\CategorieService;
use App\Services\FournisseurService;
use App\Services\ProduitService;
use App\Repositories\CategorieRepository;
use App\Repositories\FournisseurRepository;

final class ProduitController extends Controller
{
    private const TRIS = ['nom', 'reference', 'categorie', 'prix_vente', 'quantite', 'date_creation'];

    public function __construct(
        private readonly ProduitService $service,
        private readonly CategorieService $categories,
        private readonly FournisseurService $fournisseurs
    ) {
    }

    public function index(): void
    {
        $filtres = [
            'q' => trim((string) $this->query('q', '')),
            'categorie' => (string) $this->query('categorie', ''),
            'fournisseur' => (string) $this->query('fournisseur', ''),
            'etat' => (string) $this->query('etat', ''),
            'actif' => (string) $this->query('actif', ''),
        ];

        // Un client ne voit que les produits actifs.
        if (!Auth::isStaff()) {
            $filtres['actif'] = '1';
        }

        $tri = (string) $this->query('tri', 'nom');

        if (!in_array($tri, self::TRIS, true)) {
            $tri = 'nom';
        }

        $direction = strtoupper((string) $this->query('direction', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        $total = $this->service->compter($filtres);
        $paginator = Paginator::fromRequest($total, 15);

        $this->render('produits/index', [
            'title' => 'Produits',
            'produits' => $this->service->lister($filtres, $tri, $direction, $paginator->parPage(), $paginator->offset()),
            'paginator' => $paginator,
            'filtres' => $filtres,
            'tri' => $tri,
            'direction' => $direction,
            'categories' => $this->service->categoriesFiltre(),
            'fournisseurs' => $this->service->fournisseursFiltre(),
        ]);
    }

    public function create(): void
    {
        $this->render('produits/create', [
            'title' => 'Nouveau produit',
            'categories' => $this->categories->actives(),
            'fournisseurs' => $this->fournisseurs->actifs(),
            'unites' => Produit::UNITES,
        ]);
    }

    public function store(): void
    {
        $donnees = $this->donneesFormulaire();
        $erreurs = $this->service->creer($donnees);

        if ($erreurs !== []) {
            Flash::errors($erreurs);
            Flash::old($donnees);
            Flash::error('Veuillez corriger les champs signalés.');
            $this->redirect('/produits/nouveau');

            return;
        }

        Flash::success('Produit créé. Pensez à initialiser son stock si nécessaire.');
        $this->redirect('/produits');
    }

    public function show(string $id): void
    {
        $produit = $this->service->trouver((int) $id);

        if ($produit === null) {
            Http::abort(404, 'Produit introuvable.');
        }

        if (!Auth::isStaff() && (!$produit->actif || $produit->estSupprime())) {
            Http::abort(404, 'Produit introuvable.');
        }

        $this->render('produits/show', [
            'title' => 'Fiche produit',
            'produit' => $produit,
        ]);
    }

    public function edit(string $id): void
    {
        $produit = $this->service->trouver((int) $id);

        if ($produit === null) {
            Http::abort(404, 'Produit introuvable.');
        }

        $this->render('produits/edit', [
            'title' => 'Modifier un produit',
            'produit' => $produit,
            'categories' => $this->categories->actives(),
            'fournisseurs' => $this->fournisseurs->actifs(),
            'unites' => Produit::UNITES,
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
            $this->redirect('/produits/' . (int) $id . '/modifier');

            return;
        }

        Flash::success('Produit modifié avec succès.');
        $this->redirect('/produits/' . (int) $id);
    }

    public function toggle(string $id): void
    {
        $produit = $this->service->trouver((int) $id);

        if ($produit === null) {
            Http::abort(404, 'Produit introuvable.');
        }

        $erreur = $this->service->changerStatut((int) $id, !$produit->actif);

        if ($erreur !== null) {
            Flash::error($erreur);
        } else {
            Flash::success($produit->actif ? 'Produit désactivé.' : 'Produit activé.');
        }

        $this->redirect('/produits/' . (int) $id);
    }

    public function destroy(string $id): void
    {
        $erreur = $this->service->supprimer((int) $id);

        if ($erreur !== null) {
            Flash::error($erreur);
        } else {
            Flash::success('Produit supprimé. Il est récupérable depuis la corbeille.');
        }

        $this->redirect('/produits');
    }

    /**
     * @return array<string, mixed>
     */
    private function donneesFormulaire(): array
    {
        return [
            'categorie_id' => (string) $this->input('categorie_id', ''),
            'fournisseur_id' => (string) $this->input('fournisseur_id', ''),
            'nom' => (string) $this->input('nom', ''),
            'reference' => (string) $this->input('reference', ''),
            'description' => (string) $this->input('description', ''),
            'prix_achat' => (string) $this->input('prix_achat', '0'),
            'prix_vente' => (string) $this->input('prix_vente', '0'),
            'unite' => (string) $this->input('unite', 'piece'),
            'seuil_alerte' => (string) $this->input('seuil_alerte', '0'),
            'actif' => (string) $this->input('actif', '0'),
        ];
    }
}