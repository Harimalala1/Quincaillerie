<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\CorbeilleRepository;
use InvalidArgumentException;
use Throwable;

/**
 * Restauration et suppression définitive des éléments de la corbeille.
 * La suppression définitive est réservée à l'administrateur par la route.
 */
final class CorbeilleService
{
    private const TYPES = [
        'produits' => ['libelle' => 'Produit', 'entite' => 'produit'],
        'categories' => ['libelle' => 'Catégorie', 'entite' => 'categorie'],
        'fournisseurs' => ['libelle' => 'Fournisseur', 'entite' => 'fournisseur'],
    ];

    public function __construct(private readonly CorbeilleRepository $corbeille)
    {
    }

    /**
     * @return array<int, array{table: string, id: int, nom: string, date: string|null, type: string, supprimable: bool, raison: string|null}>
     */
    public function lister(): array
    {
        $items = $this->corbeille->lister();

        foreach ($items as $index => $item) {
            $dependances = $this->corbeille->compterDependances($item['table'], $item['id']);

            $items[$index]['type'] = self::TYPES[$item['table']]['libelle'];
            $items[$index]['supprimable'] = $dependances === 0;
            $items[$index]['raison'] = $this->raison($item['table'], $dependances);
        }

        return $items;
    }

    public function restaurer(string $table, int $id): ?string
    {
        if ($this->nomSupprime($table, $id) === null) {
            return 'Élément introuvable dans la corbeille.';
        }

        $this->corbeille->restaurer($table, $id);
        AuditService::log(
            strtoupper(self::TYPES[$table]['entite']) . '_RESTAURATION',
            self::TYPES[$table]['entite'],
            $id
        );

        return null;
    }

    public function supprimerDefinitivement(string $table, int $id): ?string
    {
        $nom = $this->nomSupprime($table, $id);

        if ($nom === null) {
            return 'Élément introuvable dans la corbeille.';
        }

        if ($this->corbeille->compterDependances($table, $id) > 0) {
            return $this->refus($table);
        }

        $pdo = Database::connection();

        try {
            $pdo->beginTransaction();
            $this->corbeille->supprimer($table, $id);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Suppression définitive impossible : ' . $exception->getMessage());

            return 'Suppression impossible : des données liées existent encore.';
        }

        AuditService::log(
            strtoupper(self::TYPES[$table]['entite']) . '_SUPPRESSION_DEFINITIVE',
            self::TYPES[$table]['entite'],
            $id,
            ['nom' => $nom]
        );

        return null;
    }

    private function nomSupprime(string $table, int $id): ?string
    {
        if ($id < 1 || !isset(self::TYPES[$table])) {
            return null;
        }

        try {
            return $this->corbeille->trouverSupprime($table, $id);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function raison(string $table, int $dependances): ?string
    {
        if ($dependances === 0) {
            return null;
        }

        return match ($table) {
            'produits' => 'Historique de stock ou de commandes conservé.',
            'categories' => 'Des produits utilisent encore cette catégorie.',
            'fournisseurs' => 'Des produits sont encore liés à ce fournisseur.',
            default => 'Des données liées existent encore.',
        };
    }

    private function refus(string $table): string
    {
        return match ($table) {
            'produits' => 'Suppression définitive impossible : ce produit a un historique de stock ou de commandes.',
            'categories' => 'Suppression définitive impossible : des produits utilisent encore cette catégorie.',
            'fournisseurs' => 'Suppression définitive impossible : des produits sont encore liés à ce fournisseur.',
            default => 'Suppression définitive impossible : des données liées existent encore.',
        };
    }
}
