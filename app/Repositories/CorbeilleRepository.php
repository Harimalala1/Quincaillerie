<?php

declare(strict_types=1);

namespace App\Repositories;

use InvalidArgumentException;
use PDO;

/**
 * Accès aux éléments supprimés logiquement (corbeille).
 */
final class CorbeilleRepository
{
    /**
     * Tables gérées par la corbeille. Liste blanche : aucune table ne doit
     * venir directement de la requête HTTP.
     */
    public const TABLES = ['produits', 'categories', 'fournisseurs'];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array<int, array{table: string, id: int, nom: string, date: string|null}>
     */
    public function lister(): array
    {
        $items = [];

        foreach (self::TABLES as $table) {
            $requete = $this->pdo->query("
                SELECT id, nom, date_suppression
                FROM {$table}
                WHERE date_suppression IS NOT NULL
                ORDER BY date_suppression DESC
            ");

            foreach ($requete as $ligne) {
                $items[] = [
                    'table' => $table,
                    'id' => (int) $ligne['id'],
                    'nom' => (string) $ligne['nom'],
                    'date' => $ligne['date_suppression'] === null
                        ? null
                        : (string) $ligne['date_suppression'],
                ];
            }
        }

        usort(
            $items,
            static fn (array $a, array $b): int => strcmp((string) $b['date'], (string) $a['date'])
        );

        return $items;
    }

    /**
     * Nom de l'élément s'il est bien dans la corbeille, sinon null.
     */
    public function trouverSupprime(string $table, int $id): ?string
    {
        $requete = $this->pdo->prepare("
            SELECT nom
            FROM {$this->table($table)}
            WHERE id = :id
              AND date_suppression IS NOT NULL
        ");
        $requete->execute(['id' => $id]);
        $nom = $requete->fetchColumn();

        return $nom === false ? null : (string) $nom;
    }

    /**
     * Nombre de données liées qui empêchent une suppression définitive.
     */
    public function compterDependances(string $table, int $id): int
    {
        $requete = match ($this->table($table)) {
            'produits' => $this->pdo->prepare('
                SELECT (SELECT COUNT(*) FROM mouvements_stock WHERE produit_id = :id)
                     + (SELECT COUNT(*) FROM lignes_commande WHERE produit_id = :id)
            '),
            'categories' => $this->pdo->prepare(
                'SELECT COUNT(*) FROM produits WHERE categorie_id = :id'
            ),
            'fournisseurs' => $this->pdo->prepare(
                'SELECT COUNT(*) FROM produits WHERE fournisseur_id = :id'
            ),
        };

        $requete->execute(['id' => $id]);

        return (int) $requete->fetchColumn();
    }

    public function supprimer(string $table, int $id): void
    {
        $this->pdo->prepare("
            DELETE FROM {$this->table($table)}
            WHERE id = :id
              AND date_suppression IS NOT NULL
        ")->execute(['id' => $id]);
    }

    public function restaurer(string $table, int $id): void
    {
        $this->pdo->prepare("
            UPDATE {$this->table($table)}
            SET date_suppression = NULL,
                actif = 1,
                date_modification = CURRENT_TIMESTAMP
            WHERE id = :id
        ")->execute(['id' => $id]);
    }

    private function table(string $table): string
    {
        if (!in_array($table, self::TABLES, true)) {
            throw new InvalidArgumentException('Table inconnue pour la corbeille.');
        }

        return $table;
    }
}
