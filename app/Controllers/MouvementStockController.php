<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Http;
use App\Core\Paginator;
use App\Services\MouvementStockService;

final class MouvementStockController extends Controller
{
    public function __construct(private readonly MouvementStockService $service)
    {
    }

    public function index(): void
    {
        $filtres = [
            'q' => trim((string) $this->query('q', '')),
            'produit' => (string) $this->query('produit', ''),
            'type' => (string) $this->query('type', ''),
            'categorie' => (string) $this->query('categorie', ''),
            'fournisseur' => (string) $this->query('fournisseur', ''),
            'utilisateur' => (string) $this->query('utilisateur', ''),
            'date_debut' => (string) $this->query('date_debut', ''),
            'date_fin' => (string) $this->query('date_fin', ''),
        ];

        $tri = (string) $this->query('tri', 'date_mouvement');
        $direction = strtoupper((string) $this->query('direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        $total = $this->service->compter($filtres);
        $paginator = Paginator::fromRequest($total, 20);

        $this->render('mouvements/index', [
            'title' => 'Mouvements de stock',
            'mouvements' => $this->service->lister(
                $filtres,
                $tri,
                $direction,
                $paginator->parPage(),
                $paginator->offset()
            ),
            'tri' => $tri,
            'direction' => $direction,
            'paginator' => $paginator,
            'filtres' => $filtres,
            'produits' => $this->service->produitsActifs(),
            'categories' => $this->service->categoriesFiltre(),
            'fournisseurs' => $this->service->fournisseursFiltre(),
            'utilisateurs' => $this->service->utilisateursFiltre(),
        ]);
    }

    public function entreeForm(): void
    {
        $this->render('mouvements/entree', [
            'title' => 'Nouvelle entrée de stock',
            'produits' => $this->service->produitsActifs(),
            'produitSelectionne' => (string) $this->query('produit', ''),
        ]);
    }

    public function entreeStore(): void
    {
        $produitId = (int) $this->input('produit_id', 0);
        $donnees = $this->donneesFormulaire();
        $erreurs = $this->service->entree($produitId, $donnees);

        if ($erreurs !== []) {
            $this->retourErreur($erreurs, $donnees, '/mouvements/entree');

            return;
        }

        Flash::success('Entrée de stock enregistrée avec succès.');
        $this->redirect('/mouvements');
    }

    public function sortieForm(): void
    {
        $this->render('mouvements/sortie', [
            'title' => 'Nouvelle sortie de stock',
            'produits' => $this->service->produitsActifs(),
            'produitSelectionne' => (string) $this->query('produit', ''),
        ]);
    }

    public function sortieStore(): void
    {
        $produitId = (int) $this->input('produit_id', 0);
        $donnees = $this->donneesFormulaire();
        $erreurs = $this->service->sortie($produitId, $donnees);

        if ($erreurs !== []) {
            $this->retourErreur($erreurs, $donnees, '/mouvements/sortie', $produitId);

            return;
        }

        Flash::success('Sortie de stock enregistrée avec succès.');
        $this->redirect('/mouvements');
    }

    public function initialisationForm(): void
    {
        $this->render('mouvements/initialisation', [
            'title' => 'Initialisation du stock',
            'produits' => $this->service->produitsInitialisables(),
            'produitSelectionne' => (string) $this->query('produit', ''),
        ]);
    }

    public function initialisationStore(): void
    {
        $produitId = (int) $this->input('produit_id', 0);
        $donnees = $this->donneesFormulaire();
        $erreurs = $this->service->initialisation($produitId, $donnees);

        if ($erreurs !== []) {
            $this->retourErreur($erreurs, $donnees, '/mouvements/initialisation');

            return;
        }

        Flash::success('Stock initial enregistré avec succès.');
        $this->redirect('/mouvements');
    }

    public function show(string $id): void
    {
        $mouvement = $this->service->trouver((int) $id);

        if ($mouvement === null) {
            Http::abort(404, 'Mouvement introuvable.');
        }

        $this->render('mouvements/show', [
            'title' => 'Détail du mouvement',
            'mouvement' => $mouvement,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function donneesFormulaire(): array
    {
        return [
            'quantite' => (string) $this->input('quantite', ''),
            'cout_unitaire' => (string) $this->input('cout_unitaire', ''),
            'motif' => (string) $this->input('motif', ''),
            'reference_document' => (string) $this->input('reference_document', ''),
            'date_mouvement' => (string) $this->input('date_mouvement', date('Y-m-d')),
        ];
    }

    /**
     * @param array<string, string> $erreurs
     * @param array<string, string> $donnees
     */
    private function retourErreur(
        array $erreurs,
        array $donnees,
        string $url,
        int $produitId = 0
    ): void {
        Flash::errors($erreurs);
        Flash::old($donnees + ['produit_id' => (string) $produitId]);
        Flash::error($erreurs['general'] ?? 'Veuillez corriger les champs signalés.');

        $this->redirect($url);
    }
}