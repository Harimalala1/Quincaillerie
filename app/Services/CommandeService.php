<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Commande;
use App\Models\LigneCommande;
use App\Models\Produit;
use App\Repositories\CommandeRepository;
use App\Repositories\MouvementStockRepository;
use App\Repositories\ProduitRepository;
use PDOException;
use Throwable;

final class CommandeService
{
    private const CLE_PANIER = 'panier';

    public function __construct(
        private readonly CommandeRepository $commandes,
        private readonly ProduitRepository $produits,
        private readonly MouvementStockRepository $mouvements
    ) {
    }

    /**
     * Panier courant : lignes enrichies du produit et du montant.
     *
     * @return array{articles: array<int, array{produit: Produit, quantite: float, montant: int}>, total: int}
     */
    public function panier(): array
    {
        $panier = $this->panierBrut();
        $articles = [];
        $total = 0;

        foreach ($panier as $produitId => $quantite) {
            $produit = $this->produits->trouverParId((int) $produitId);

            if ($produit === null || !$produit->actif || $produit->estSupprime()) {
                $this->retirerDuPanier((int) $produitId);
                continue;
            }

            $quantite = (float) $quantite;
            $montant = (int) round($quantite * $produit->prixVente);

            $articles[] = [
                'produit' => $produit,
                'quantite' => $quantite,
                'montant' => $montant,
            ];

            $total += $montant;
        }

        return ['articles' => $articles, 'total' => $total];
    }

    /**
     * @return array<string, string>
     */
    public function ajouterAuPanier(int $produitId, float $quantite): array
    {
        $produit = $this->produits->trouverParId($produitId);

        if ($produit === null || !$produit->actif || $produit->estSupprime()) {
            return ['produit_id' => 'Ce produit n\'est plus disponible.'];
        }

        if ($quantite <= 0) {
            return ['quantite' => 'La quantité doit être strictement positive.'];
        }

        if ($quantite > $produit->quantiteDisponible) {
            return ['quantite' => 'Stock insuffisant : ' . qte($produit->quantiteDisponible)
                . ' ' . $produit->unite . ' disponible(s).'];
        }

        $panier = $this->panierBrut();
        $panier[$produitId] = ($panier[$produitId] ?? 0) + $quantite;

        Session::set(self::CLE_PANIER, $panier);

        return [];
    }

    /**
     * @return array<string, string>
     */
    public function modifierQuantite(int $produitId, float $quantite): array
    {
        if ($quantite <= 0) {
            return ['quantite' => 'La quantité doit être strictement positive.'];
        }

        $produit = $this->produits->trouverParId($produitId);

        if ($produit === null || !$produit->actif || $produit->estSupprime()) {
            $this->retirerDuPanier($produitId);

            return ['produit_id' => 'Ce produit n\'est plus disponible.'];
        }

        if ($quantite > $produit->quantiteDisponible) {
            return ['quantite' => 'Stock insuffisant : ' . qte($produit->quantiteDisponible)
                . ' ' . $produit->unite . ' disponible(s).'];
        }

        $panier = $this->panierBrut();
        $panier[$produitId] = $quantite;
        Session::set(self::CLE_PANIER, $panier);

        return [];
    }

    public function retirerDuPanier(int $produitId): void
    {
        $panier = $this->panierBrut();
        unset($panier[$produitId]);

        Session::set(self::CLE_PANIER, $panier);
    }

    public function viderPanier(): void
    {
        Session::forget(self::CLE_PANIER);
    }

    /**
     * @return array<string, string>
     */
    public function validerCommande(int $clientId): array
    {
        $panier = $this->panier();
        $articles = $panier['articles'];

        if ($articles === []) {
            return ['general' => 'Votre panier est vide.'];
        }

        foreach ($articles as $article) {
            if ($article['quantite'] > $article['produit']->quantiteDisponible) {
                return ['general' => 'Stock insuffisant pour « ' . $article['produit']->nom
                    . ' » : ' . qte($article['produit']->quantiteDisponible)
                    . ' ' . $article['produit']->unite . ' disponible(s).'];
            }
        }

        $pdo = Database::connection();

        try {
            $pdo->beginTransaction();

            $reference = $this->commandes->referenceSuivante();

            $commandeId = $this->commandes->creer([
                'client_id' => $clientId,
                'reference' => $reference,
                'statut' => 'en_attente',
                'commentaire' => null,
                'telephone_contact' => null,
                'adresse_livraison' => null,
            ]);
            $this->commandes->enregistrerHistoriqueStatut(
                $commandeId,
                null,
                'en_attente',
                $clientId
            );

            foreach ($articles as $article) {
                $produit = $article['produit'];

                $this->commandes->ajouterLigne([
                    'commande_id' => $commandeId,
                    'produit_id' => $produit->id,
                    'quantite' => $article['quantite'],
                    'prix_unitaire' => $produit->prixVente,
                    'montant_ligne' => $article['montant'],
                    'nom_produit' => $produit->nom,
                ]);
            }

            $pdo->commit();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Commande impossible : ' . $exception->getMessage());

            return ['general' => 'La commande n\'a pas pu être enregistrée. Réessayez.'];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Commande impossible : ' . $exception->getMessage());

            return ['general' => 'Une erreur inattendue est survenue. La commande n\'a pas été créée.'];
        }

        $this->viderPanier();

        AuditService::log('COMMANDE_CREATION', 'commande', $commandeId, [
            'reference' => $reference,
            'total' => $panier['total'],
            'lignes' => count($articles),
        ]);

        return [];
    }

    /**
     * Renseigne les coordonnées figées et le commentaire (après création ou avant).
     */
    public function mettreAJourCoordonnees(int $commandeId, array $donnees): void
    {
        // Utilisé par le contrôleur avant la création si besoin (réservé aux évolutions).
    }

    public function compterClient(int $clientId, array $filtres): int
    {
        return $this->commandes->compterClient($clientId, $filtres);
    }

    /** @return array<int, Commande> */
    public function listerClient(
        int $clientId,
        array $filtres,
        string $tri,
        string $direction,
        int $limite,
        int $offset
    ): array {
        return $this->commandes->paginerClient($clientId, $filtres, $tri, $direction, $limite, $offset);
    }

    /**
     * @return array{commande: Commande, lignes: array<int, LigneCommande>}|null
     */
    public function detailClient(int $commandeId, int $clientId): ?array
    {
        $commande = $this->commandes->trouverParId($commandeId);

        if ($commande === null || $commande->clientId !== $clientId) {
            return null;
        }

        return [
            'commande' => $commande,
            'lignes' => $this->commandes->lignes($commandeId),
        ];
    }

    /**
     * @return string|null message d'erreur
     */

    public function annulerParClient(int $commandeId, int $clientId): ?string
    {
        $commande = $this->commandes->trouverParId($commandeId);

        if ($commande === null || $commande->clientId !== $clientId) {
            return 'Commande introuvable.';
        }

        if (!$commande->peutEtreAnnuleeParClient()) {
            return 'Cette commande ne peut plus être annulée. Contactez un gestionnaire.';
        }

        $pdo = Database::connection();

        try {
            $pdo->beginTransaction();

            $ancienStatut = $commande->statut;
            $nouveauStatut = 'annulee';

            $miseAJour = $this->commandes->mettreAJourStatut(
                $commandeId,
                $nouveauStatut,
                null,
                $ancienStatut
            );

            if (!$miseAJour) {
                $pdo->rollBack();

                return 'La commande a déjà été traitée. Rechargez la page.';
            }

            $this->commandes->enregistrerHistoriqueStatut(
                $commandeId,
                $ancienStatut,
                $nouveauStatut,
                $clientId
            );

            $pdo->commit();

        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                'Historique annulation commande : ' . $exception->getMessage()
            );

            return 'Une erreur est survenue lors de l\'annulation de la commande.';
        }

        AuditService::log('COMMANDE_ANNULATION_CLIENT', 'commande', $commandeId, [
            'reference' => $commande->reference,
        ]);

        return null;
    }
    /**
     * @return array<int, float>
     */
    private function panierBrut(): array
    {
        $panier = Session::get(self::CLE_PANIER, []);

        return is_array($panier) ? $panier : [];
    }

    private function qte(float $quantite): string
    {
        $formate = number_format($quantite, 2, ',', ' ');
        $formate = rtrim(rtrim($formate, '0'), ',');

        return $formate === '' ? '0' : $formate;
    }
}