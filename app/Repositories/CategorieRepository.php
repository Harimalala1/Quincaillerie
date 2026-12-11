<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Categorie;
use PDO;

final class CategorieRepository
{
    /** Colonnes autorisées pour le tri (liste blanche). */
    public const COLONNES_TRI = [
        'nom' => 'c.nom',
        'nombre_produits' => 'nombre_produits',
        'actif' => 'c.actif',
        'date_modification' => 'c.date_modification',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array{q?: string, actif?: string} $filtres
     * @return array<int, Categorie>
     */
    public function paginer(
        array $filtres,
        string $tri,
        string $direction,
        int $limite,
        int $offset
    ): array {
        [$where, $params] = $this->construireWhere($filtres);

        $colonne = self::COLONNES_TRI[$tri] ?? self::COLONNES_TRI['nom'];
        $sens = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $requete = $this->pdo->prepare("
            SELECT c.*,
                   (
                       SELECT COUNT(*)
                       FROM produits p
                       WHERE p.categorie_id = c.id
                         AND p.date_suppression IS NULL
                   ) AS nombre_produits
            FROM categories c
            {$where}
            ORDER BY {$colonne} {$sens}, c.id ASC
            LIMIT :limite OFFSET :offset
        ");

        foreach ($params as $cle => $valeur) {
            $requete->bindValue(':' . $cle, $valeur);
        }

        $requete->bindValue(':limite', $limite, PDO::PARAM_INT);
        $requete->bindValue(':offset', $offset, PDO::PARAM_INT);
        $requete->execute();

        return array_map(
            static fn (array $ligne): Categorie => Categorie::fromRow($ligne),
            $requete->fetchAll()
        );
    }

    /**
     * @param array{q?: string, actif?: string} $filtres
     */
    public function compter(array $filtres): int
    {
        [$where, $params] = $this->construireWhere($filtres);

        $requete = $this->pdo->prepare("SELECT COUNT(*) FROM categories c {$where}");
        $requete->execute($params);

        return (int) $requete->fetchColumn();
    }

    public function trouverParId(int $id): ?Categorie
    {
        $requete = $this->pdo->prepare("
            SELECT c.*,
                   (
                       SELECT COUNT(*)
                       FROM produits p
                       WHERE p.categorie_id = c.id
                         AND p.date_suppression IS NULL
                   ) AS nombre_produits
            FROM categories c
            WHERE c.id = :id
            LIMIT 1
        ");
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : Categorie::fromRow($ligne);
    }

    public function nomExiste(string $nom, ?int $exclureId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM categories WHERE nom = :nom AND date_suppression IS NULL';
        $params = ['nom' => trim($nom)];

        if ($exclureId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exclureId;
        }

        $requete = $this->pdo->prepare($sql);
        $requete->execute($params);

        return (int) $requete->fetchColumn() > 0;
    }

    public function creer(array $donnees): int
    {
        $requete = $this->pdo->prepare("
            INSERT INTO categories (nom, description, actif)
            VALUES (:nom, :description, :actif)
        ");

        $requete->execute([
            'nom' => $donnees['nom'],
            'description' => $donnees['description'],
            'actif' => $donnees['actif'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function modifier(int $id, array $donnees): void
    {
        $requete = $this->pdo->prepare("
            UPDATE categories
            SET nom = :nom,
                description = :description,
                actif = :actif
            WHERE id = :id
        ");

        $requete->execute([
            'nom' => $donnees['nom'],
            'description' => $donnees['description'],
            'actif' => $donnees['actif'],
            'id' => $id,
        ]);
    }

    public function changerStatut(int $id, bool $actif): void
    {
        $this->pdo->prepare('UPDATE categories SET actif = :actif WHERE id = :id')
            ->execute(['actif' => $actif ? 1 : 0, 'id' => $id]);
    }

    public function supprimerLogiquement(int $id): void
    {
        $this->pdo->prepare("
            UPDATE categories
            SET date_suppression = CURRENT_TIMESTAMP,
                actif = 0
            WHERE id = :id
        ")->execute(['id' => $id]);
    }

    public function restaurer(int $id): void
    {
        $this->pdo->prepare("
            UPDATE categories
            SET date_suppression = NULL,
                actif = 1
            WHERE id = :id
        ")->execute(['id' => $id]);
    }

    public function compterProduitsActifs(int $categorieId): int
    {
        $requete = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM produits
            WHERE categorie_id = :categorie_id
              AND date_suppression IS NULL
        ");
        $requete->execute(['categorie_id' => $categorieId]);

        return (int) $requete->fetchColumn();
    }

    /**
     * Catégories actives pour les listes déroulantes.
     *
     * @return array<int, Categorie>
     */
    public function actives(): array
    {
        $requete = $this->pdo->query("
            SELECT *
            FROM categories
            WHERE actif = 1
              AND date_suppression IS NULL
            ORDER BY nom ASC
        ");

        return array_map(
            static fn (array $ligne): Categorie => Categorie::fromRow($ligne),
            $requete->fetchAll()
        );
    }

    /**
     * @param array{q?: string, actif?: string} $filtres
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function construireWhere(array $filtres): array
    {
        $conditions = ['c.date_suppression IS NULL'];
        $params = [];

        $recherche = trim((string) ($filtres['q'] ?? ''));

        if ($recherche !== '') {
            $conditions[] = '(c.nom LIKE :q1 OR c.description LIKE :q2)';
            $motif = '%' . $recherche . '%';
            $params['q1'] = $motif;
            $params['q2'] = $motif;
        }

        $actif = (string) ($filtres['actif'] ?? '');

        if ($actif === '1' || $actif === '0') {
            $conditions[] = 'c.actif = :actif';
            $params['actif'] = (int) $actif;
        }

        return [' WHERE ' . implode(' AND ', $conditions), $params];
    }
}