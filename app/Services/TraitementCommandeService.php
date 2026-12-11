<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Commande;
use App\Models\LigneCommande;
use App\Repositories\CommandeRepository;
use App\Repositories\MouvementStockRepository;
use PDOException;
use Throwable;

final class TraitementCommandeService
{
    public function __construct(
        private readonly CommandeRepository $commandes,
        private readonly MouvementStockRepository $mouvements
    ) {
    }

    public function compter(array $filtres): int
    {
        return $this->commandes->compterStaff($filtres);
    }

    /** @return array<int, Commande> */
    public function lister(
        array $filtres,
        string $tri,
        string $direction,
        int $limite,
        int $offset
    ): array {
        return $this->commandes->paginerStaff($filtres, $tri, $direction, $limite, $offset);
    }

    /** @return array<int, array{id: int, nom: string}> */
    public function clientsFiltre(): array
    {
        return $this->commandes->clientsFiltre();
    }

    /**
     * @return array{commande: Commande, lignes: array<int, LigneCommande>}|null
     */
    public function detail(int $id): ?array
    {
        $commande = $this->commandes->trouverParId($id);

        if ($commande === null) {
            return null;
        }

        return [
            'commande' => $commande,
            'lignes' => $this->commandes->lignes($id),
        ];
    }

    /**
     * en_attente → confirmee
     *
     * @return string|null message d'erreur
     */
    // public function confirmer(int $commandeId, int $staffId): ?string
    // {
    //     $commande = $this->commandes->trouverParId($commandeId);

    //     if ($commande === null) {
    //         return 'Commande introuvable.';
    //     }

    //     if ($commande->statut !== 'en_attente') {
    //         return 'Seule une commande « en attente » peut être confirmée.';
    //     }

    //     if (!$this->commandes->mettreAJourStatut($commandeId, 'confirmee', $staffId, 'en_attente')) {
    //         return 'La commande a déjà été traitée. Rechargez la page.';
    //     }

    //     AuditService::log('COMMANDE_CONFIRMATION', 'commande', $commandeId, [
    //         'reference' => $commande->reference,
    //     ]);

    //     return null;
    // }

    /**
     * en_attente → confirmee
     *
     * @return string|null message d'erreur
     */
    public function confirmer(int $commandeId, int $staffId): ?string
    {
        $pdo = Database::connection();

        try {
            $pdo->beginTransaction();

            $commande = $this->commandes->trouverParId($commandeId);

            if ($commande === null) {
                $pdo->rollBack();
                return 'Commande introuvable.';
            }

            if ($commande->statut !== 'en_attente') {
                $pdo->rollBack();
                return 'Seule une commande « en attente » peut être confirmée.';
            }

            $ancienStatut = $commande->statut;
            $nouveauStatut = 'confirmee';

            if (!$this->commandes->mettreAJourStatut(
                $commandeId,
                $nouveauStatut,
                $staffId,
                $ancienStatut
            )) {
                $pdo->rollBack();
                return 'La commande a déjà été traitée. Rechargez la page.';
            }

            $this->commandes->enregistrerHistoriqueStatut(
                $commandeId,
                $ancienStatut,
                $nouveauStatut,
                $staffId
            );

            $pdo->commit();

        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Confirmation commande : ' . $exception->getMessage());

            return 'Une erreur est survenue lors de la confirmation.';
        }

        AuditService::log('COMMANDE_CONFIRMATION', 'commande', $commandeId, [
            'reference' => $commande->reference,
        ]);

        return null;
    }


    /**
     * confirmee → livree : crée les sorties de stock dans la même transaction.
     *
     * @return string|null message d'erreur
     */
    public function livrer(int $commandeId, int $staffId): ?string
    {
        $pdo = Database::connection();
        $commande = null;

        try {
            $pdo->beginTransaction();

            $commande = $this->commandes->trouverParId($commandeId);

            if ($commande === null) {
                $pdo->rollBack();

                return 'Commande introuvable.';
            }

            if ($commande->statut !== 'confirmee') {
                $pdo->rollBack();

                return 'Seule une commande « confirmée » peut être livrée.';
            }

            $lignes = $this->commandes->lignes($commandeId);

            if ($lignes === []) {
                $pdo->rollBack();

                return 'Cette commande ne contient aucune ligne.';
            }

            foreach ($lignes as $ligne) {
                $stock = $this->mouvements->stockDisponible($ligne->produitId);

                if ($ligne->quantite > $stock) {
                    $pdo->rollBack();

                    return 'Stock insuffisant pour « ' . $ligne->nomProduit . ' » : '
                        . $this->formaterQuantite($stock) . ' ' . ($ligne->unite ?? '')
                        . ' disponible(s), ' . $this->formaterQuantite($ligne->quantite)
                        . ' demandé(s).';
                }
            }

            // Garde d'idempotence : si une autre requête a déjà livré, 0 ligne affectée.
            // if (!$this->commandes->mettreAJourStatut($commandeId, 'livree', $staffId, 'confirmee')) {
            //     $pdo->rollBack();

            //     return 'La commande a déjà été livrée ou modifiée. Rechargez la page.';
            // }
            $ancienStatut = $commande->statut;
            $nouveauStatut = 'livree';

            if (!$this->commandes->mettreAJourStatut(
                $commandeId,
                $nouveauStatut,
                $staffId,
                $ancienStatut
            )) {
                $pdo->rollBack();

                return 'La commande a déjà été livrée ou modifiée. Rechargez la page.';
            }

            // Enregistrer le changement de statut dans l'historique.
            $this->commandes->enregistrerHistoriqueStatut(
                $commandeId,
                $ancienStatut,
                $nouveauStatut,
                $staffId
            );

            foreach ($lignes as $ligne) {
                $this->mouvements->creer([
                    'produit_id' => $ligne->produitId,
                    'utilisateur_id' => $staffId,
                    'commande_id' => $commandeId,
                    'type_mouvement' => 'sortie',
                    'quantite' => $ligne->quantite,
                    'cout_unitaire' => null,
                    'motif' => 'Livraison commande ' . $commande->reference,
                    'reference_document' => $commande->reference,
                    'date_mouvement' => date('Y-m-d H:i:s'),
                ]);
            }

            $pdo->commit();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = $exception->getMessage();

            if (str_contains($message, 'Stock insuffisant')) {
                return 'Stock insuffisant : la livraison a été annulée, aucune donnée n\'a été modifiée.';
            }

            if (str_contains($message, 'Produit inactif')) {
                return 'Un produit de la commande est inactif ou supprimé : livraison impossible.';
            }

            error_log('Livraison commande : ' . $message);

            return 'La livraison a échoué. Aucune donnée n\'a été modifiée.';
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Livraison commande : ' . $exception->getMessage());

            return 'Une erreur inattendue a annulé la livraison.';
        }

        AuditService::log('COMMANDE_LIVRAISON', 'commande', $commandeId, [
            'reference' => $commande->reference,
            'lignes' => count($this->commandes->lignes($commandeId)),
        ]);

        return null;
    }

    // /**
    //  * en_attente|confirmee → annulee
    //  *
    //  * @return string|null message d'erreur
    //  */
    // public function annuler(int $commandeId, int $staffId): ?string
    // {
    //     $commande = $this->commandes->trouverParId($commandeId);

    //     if ($commande === null) {
    //         return 'Commande introuvable.';
    //     }

    //     if (!in_array($commande->statut, ['en_attente', 'confirmee'], true)) {
    //         return 'Cette commande ne peut plus être annulée.';
    //     }

    //     if (!$this->commandes->mettreAJourStatut(
    //         $commandeId,
    //         'annulee',
    //         $staffId,
    //         $commande->statut
    //     )) {
    //         return 'La commande a déjà été traitée. Rechargez la page.';
    //     }

    //     AuditService::log('COMMANDE_ANNULATION', 'commande', $commandeId, [
    //         'reference' => $commande->reference,
    //         'ancien_statut' => $commande->statut,
    //     ]);

    //     return null;
    // }

    /**
     * en_attente|confirmee → annulee
     *
     * @return string|null message d'erreur
     */
    public function annuler(int $commandeId, int $staffId): ?string
    {
        $pdo = Database::connection();

        try {
            $pdo->beginTransaction();

            $commande = $this->commandes->trouverParId($commandeId);

            if ($commande === null) {
                $pdo->rollBack();
                return 'Commande introuvable.';
            }

            if (!in_array($commande->statut, ['en_attente', 'confirmee'], true)) {
                $pdo->rollBack();
                return 'Cette commande ne peut plus être annulée.';
            }

            $ancienStatut = $commande->statut;
            $nouveauStatut = 'annulee';

            if (!$this->commandes->mettreAJourStatut(
                $commandeId,
                $nouveauStatut,
                $staffId,
                $ancienStatut
            )) {
                $pdo->rollBack();
                return 'La commande a déjà été traitée. Rechargez la page.';
            }

            $this->commandes->enregistrerHistoriqueStatut(
                $commandeId,
                $ancienStatut,
                $nouveauStatut,
                $staffId
            );

            $pdo->commit();

        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Annulation commande : ' . $exception->getMessage());

            return 'Une erreur est survenue lors de l\'annulation.';
        }

        AuditService::log('COMMANDE_ANNULATION', 'commande', $commandeId, [
            'reference' => $commande->reference,
            'ancien_statut' => $ancienStatut,
        ]);

        return null;
    }


    private function formaterQuantite(float $quantite): string
    {
        $formate = number_format($quantite, 2, ',', ' ');
        $formate = rtrim(rtrim($formate, '0'), ',');

        return $formate === '' ? '0' : $formate;
    }
}