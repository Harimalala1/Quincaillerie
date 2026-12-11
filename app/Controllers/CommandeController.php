<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Http;
use App\Core\Paginator;
use App\Core\Validator;
use App\Services\CommandeService;
use App\Services\ProduitService;

final class CommandeController extends Controller
{
    public function __construct(
        private readonly CommandeService $service,
        private readonly ProduitService $produits
    ) {
    }

    public function index(): void
    {
        $filtres = ['statut' => (string) $this->query('statut', '')];
        $clientId = (int) Auth::id();

        $tri = (string) $this->query('tri', 'date_creation');
        $direction = strtoupper((string) $this->query('direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        $total = $this->service->compterClient($clientId, $filtres);
        $paginator = Paginator::fromRequest($total, 15);

        $this->render('commandes/index', [
            'title' => 'Mes commandes',
            'commandes' => $this->service->listerClient(
                $clientId,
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

    public function panier(): void
    {
        $this->render('commandes/panier', [
            'title' => 'Mon panier',
            'panier' => $this->service->panier(),
            'produits' => $this->produits->actifs(),
        ]);
    }

    public function ajouter(): void
    {
        $produitId = (int) $this->input('produit_id', 0);
        $quantite = $this->quantiteInput();
        $erreurs = $this->service->ajouterAuPanier($produitId, $quantite);

        if ($erreurs !== []) {
            Flash::errors($erreurs);
            Flash::error($erreurs['quantite'] ?? $erreurs['produit_id'] ?? 'Ajout impossible.');
        } else {
            Flash::success('Produit ajouté au panier.');
        }

        $this->redirect('/commandes/panier');
    }

    public function modifier(): void
    {
        $produitId = (int) $this->input('produit_id', 0);
        $quantite = $this->quantiteInput();
        $erreurs = $this->service->modifierQuantite($produitId, $quantite);

        if ($erreurs !== []) {
            Flash::errors($erreurs);
            Flash::error($erreurs['quantite'] ?? $erreurs['produit_id'] ?? 'Modification impossible.');
        } else {
            Flash::success('Quantité mise à jour.');
        }

        $this->redirect('/commandes/panier');
    }

    public function retirer(): void
    {
        $this->service->retirerDuPanier((int) $this->input('produit_id', 0));
        Flash::success('Article retiré du panier.');
        $this->redirect('/commandes/panier');
    }

    public function vider(): void
    {
        $this->service->viderPanier();
        Flash::success('Panier vidé.');
        $this->redirect('/commandes/panier');
    }

    public function valider(): void
    {
        $validator = Validator::make(
            [
                'telephone_contact' => trim((string) $this->input('telephone_contact', '')),
                'adresse_livraison' => trim((string) $this->input('adresse_livraison', '')),
                'commentaire' => trim((string) $this->input('commentaire', '')),
            ],
            [
                'telephone_contact' => 'nullable|max:30',
                'adresse_livraison' => 'nullable|max:255',
                'commentaire' => 'nullable|max:500',
            ],
            [
                'telephone_contact' => 'Téléphone de contact',
                'adresse_livraison' => 'Adresse de livraison',
                'commentaire' => 'Commentaire',
            ]
        );

        if ($validator->fails()) {
            Flash::errors($validator->errors());
            Flash::error('Veuillez corriger les champs signalés.');
            $this->redirect('/commandes/panier');

            return;
        }

        $erreurs = $this->service->validerCommande((int) Auth::id());

        if ($erreurs !== []) {
            Flash::errors($erreurs);
            Flash::error($erreurs['general'] ?? 'La commande n\'a pas été créée.');
            $this->redirect('/commandes/panier');

            return;
        }

        Flash::success('Commande validée. Elle est en attente de traitement.');
        $this->redirect('/commandes');
    }

    public function show(string $id): void
    {
        $detail = $this->service->detailClient((int) $id, (int) Auth::id());

        if ($detail === null) {
            Http::abort(404, 'Commande introuvable.');
        }


        $this->render('commandes/show', [
            'title' => 'Commande ' . $detail['commande']->reference,
            'commande' => $detail['commande'],
            'lignes' => $detail['lignes'],
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Mes commandes', 'url' => '/commandes'],
                ['label' => $detail['commande']->reference],
            ],
        ]);

    }

    public function annuler(string $id): void
    {
        $erreur = $this->service->annulerParClient((int) $id, (int) Auth::id());

        if ($erreur !== null) {
            Flash::error($erreur);
        } else {
            Flash::success('Commande annulée.');
        }

        $this->redirect('/commandes/' . (int) $id);
    }

    private function quantiteInput(): float
    {
        $valeur = str_replace(',', '.', trim((string) $this->input('quantite', '0')));

        return is_numeric($valeur) ? (float) $valeur : 0.0;
    }
}