<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Validator;
use App\Models\MouvementStock;
use App\Models\Produit;
use App\Repositories\MouvementStockRepository;
use App\Repositories\ProduitRepository;
use PDOException;
use Throwable;

final class MouvementStockService
{
    public function __construct(
        private readonly MouvementStockRepository $mouvements,
        private readonly ProduitRepository $produits
    ) {
    }

    public function compter(array $filtres): int
    {
        return $this->mouvements->compter($filtres);
    }

    /** @return array<int, MouvementStock> */
    public function lister(
        array $filtres,
        string $tri,
        string $direction,
        int $limite,
        int $offset
    ): array {
        return $this->mouvements->paginer($filtres, $tri, $direction, $limite, $offset);
    }

    public function trouver(int $id): ?MouvementStock
    {
        return $this->mouvements->trouverParId($id);
    }

    /** @return array<int, Produit> */
    public function produitsActifs(): array
    {
        return $this->produits->actifs();
    }

    /** @return array<int, Produit> */
    public function produitsInitialisables(): array
    {
        return $this->mouvements->produitsInitialisables();
    }

    /** @return array<int, array{id: int, nom: string}> */
    public function categoriesFiltre(): array
    {
        return $this->produits->categoriesFiltre();
    }

    /** @return array<int, array{id: int, nom: string}> */
    public function fournisseursFiltre(): array
    {
        return $this->produits->fournisseursFiltre();
    }

    /** @return array<int, array{id: int, nom: string}> */
    public function utilisateursFiltre(): array
    {
        return $this->mouvements->utilisateursFiltre();
    }

    public function stockDisponible(int $produitId): float
    {
        return $this->mouvements->stockDisponible($produitId);
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public function entree(int $produitId, array $donnees): array
    {
        return $this->enregistrer('entree', $produitId, $donnees);
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public function sortie(int $produitId, array $donnees): array
    {
        return $this->enregistrer('sortie', $produitId, $donnees);
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public function initialisation(int $produitId, array $donnees): array
    {
        return $this->enregistrer('initialisation', $produitId, $donnees);
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    private function enregistrer(string $type, int $produitId, array $donnees): array
    {
        $produit = $this->produits->trouverParId($produitId);
        $erreurs = [];

        if ($produit === null || !$produit->actif || $produit->estSupprime()) {
            return ['produit_id' => 'Le produit est introuvable, inactif ou supprimé.'];
        }

        $donnees = $this->normaliser($donnees);
        $erreurs = $this->valider($donnees);

        $quantite = (float) ($donnees['quantite'] ?? 0);

        if (!isset($erreurs['quantite']) && $quantite <= 0) {
            $erreurs['quantite'] = 'La quantité doit être strictement positive.';
        }

        if (isset($erreurs['quantite']) || isset($erreurs['motif']) || isset($erreurs['date_mouvement'])
            || isset($erreurs['cout_unitaire']) || isset($erreurs['reference_document'])
        ) {
            return $erreurs;
        }

        $stock = $this->mouvements->stockDisponible($produitId);

        if ($type === 'sortie' && $quantite > $stock) {
            $erreurs['quantite'] = 'Stock insuffisant : '
                . $this->formaterQuantite($stock) . ' ' . $produit->unite
                . ' disponible(s).';

            return $erreurs;
        }

        if ($type === 'initialisation' && $this->mouvements->aDesMouvements($produitId)) {
            return ['produit_id' => 'Ce produit possède déjà un historique : l\'initialisation est impossible.'];
        }

        $pdo = Database::connection();

        try {
            $pdo->beginTransaction();

            $id = $this->mouvements->creer([
                'produit_id' => $produitId,
                'utilisateur_id' => (int) Auth::id(),
                'commande_id' => null,
                'type_mouvement' => $type,
                'quantite' => $quantite,
                'cout_unitaire' => $donnees['cout_unitaire'] !== ''
                    ? (int) $donnees['cout_unitaire']
                    : null,
                'motif' => $donnees['motif'],
                'reference_document' => $donnees['reference_document'] !== ''
                    ? $donnees['reference_document']
                    : null,
                'date_mouvement' => $donnees['date_mouvement'] . ' ' . date('H:i:s'),
            ]);

            $pdo->commit();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            return ['general' => $this->messageErreur($exception)];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Mouvement stock impossible : ' . $exception->getMessage());

            return ['general' => 'L\'opération a échoué. Aucune donnée n\'a été enregistrée.'];
        }

        AuditService::log(
            match ($type) {
                'initialisation' => 'STOCK_INITIALISATION',
                'entree' => 'STOCK_ENTREE',
                default => 'STOCK_SORTIE',
            },
            'mouvement_stock',
            $id,
            [
                'produit_id' => $produitId,
                'quantite' => $quantite,
                'motif' => $donnees['motif'],
            ]
        );

        return [];
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, mixed>
     */
    private function normaliser(array $donnees): array
    {
        return [
            'quantite' => trim((string) ($donnees['quantite'] ?? '')),
            'cout_unitaire' => trim((string) ($donnees['cout_unitaire'] ?? '')),
            'motif' => trim((string) ($donnees['motif'] ?? '')),
            'reference_document' => trim((string) ($donnees['reference_document'] ?? '')),
            'date_mouvement' => trim((string) ($donnees['date_mouvement'] ?? '')),
        ];
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    private function valider(array $donnees): array
    {
        return Validator::make(
            $donnees,
            [
                'quantite' => 'required|numeric',
                'cout_unitaire' => 'nullable|integer|min_value:0',
                'motif' => 'required|min:2|max:255',
                'reference_document' => 'nullable|max:100',
                'date_mouvement' => 'required|date',
            ],
            [
                'quantite' => 'Quantité',
                'cout_unitaire' => 'Coût unitaire',
                'motif' => 'Motif',
                'reference_document' => 'Référence du document',
                'date_mouvement' => 'Date du mouvement',
            ]
        )->errors();
    }

    private function messageErreur(PDOException $exception): string
    {
        $message = $exception->getMessage();

        if (str_contains($message, 'Stock insuffisant')) {
            return 'Stock insuffisant : la sortie dépasse la quantité disponible.';
        }

        if (str_contains($message, 'Stock deja initialise')) {
            return 'Ce produit a déjà été initialisé.';
        }

        if (str_contains($message, 'Produit inactif')) {
            return 'Le produit est inactif ou supprimé.';
        }

        if (str_contains($message, 'Utilisateur non autorise')) {
            return 'Votre compte n\'est pas autorisé à enregistrer des mouvements.';
        }

        error_log('Mouvement stock : ' . $message);

        return 'L\'opération a été refusée par la base de données. Vérifiez les quantités.';
    }

    private function formaterQuantite(float $quantite): string
    {
        $formate = number_format($quantite, 2, ',', ' ');
        $formate = rtrim(rtrim($formate, '0'), ',');

        return $formate === '' ? '0' : $formate;
    }
}