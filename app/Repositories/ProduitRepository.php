<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Produit;
use PDO;

final class ProduitRepository
{
    /** Colonnes autorisées pour le tri (liste blanche). */
    public const COLONNES_TRI = [
        'nom' => 'p.nom',
        'reference' => 'p.reference',
        'categorie' => 'c.nom',
        'prix_vente' => 'p.prix_vente',
        'quantite' => 'quantite_disponible',
        'date_creation' => 'p.date_creation',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array{q?: string, categorie?: string, fournisseur?: string, etat?: string, actif?: string} $filtres
     * @return array<int, Produit>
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
            SELECT p.*,
                   c.nom AS categorie_nom,
                   f.nom AS fournisseur_nom,
                   COALESCE(s.quantite_disponible, 0) AS quantite_disponible,
                   COALESCE(e.etat_stock, 'rupture') AS etat_stock
            FROM produits p
            INNER JOIN categories c ON c.id = p.categorie_id
            LEFT JOIN fournisseurs f ON f.id = p.fournisseur_id
            LEFT JOIN vue_stock s ON s.produit_id = p.id
            LEFT JOIN vue_etat_stock e ON e.produit_id = p.id
            {$where}
            ORDER BY {$colonne} {$sens}, p.id ASC
            LIMIT :limite OFFSET :offset
        ");

        foreach ($params as $cle => $valeur) {
            $requete->bindValue(':' . $cle, $valeur);
        }

        $requete->bindValue(':limite', $limite, PDO::PARAM_INT);
        $requete->bindValue(':offset', $offset, PDO::PARAM_INT);
        $requete->execute();

        return array_map(
            static fn (array $ligne): Produit => Produit::fromRow($ligne),
            $requete->fetchAll()
        );
    }

    /**
     * @param array{q?: string, categorie?: string, fournisseur?: string, etat?: string, actif?: string} $filtres
     */
    public function compter(array $filtres): int
    {
        [$where, $params] = $this->construireWhere($filtres);

        $requete = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM produits p
            INNER JOIN categories c ON c.id = p.categorie_id
            LEFT JOIN fournisseurs f ON f.id = p.fournisseur_id
            LEFT JOIN vue_etat_stock e ON e.produit_id = p.id
            {$where}
        ");
        $requete->execute($params);

        return (int) $requete->fetchColumn();
    }

    public function trouverParId(int $id): ?Produit
    {
        $requete = $this->pdo->prepare("
            SELECT p.*,
                   c.nom AS categorie_nom,
                   f.nom AS fournisseur_nom,
                   COALESCE(s.quantite_disponible, 0) AS quantite_disponible,
                   COALESCE(e.etat_stock, 'rupture') AS etat_stock
            FROM produits p
            INNER JOIN categories c ON c.id = p.categorie_id
            LEFT JOIN fournisseurs f ON f.id = p.fournisseur_id
            LEFT JOIN vue_stock s ON s.produit_id = p.id
            LEFT JOIN vue_etat_stock e ON e.produit_id = p.id
            WHERE p.id = :id
            LIMIT 1
        ");
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : Produit::fromRow($ligne);
    }

    public function referenceExiste(string $reference, ?int $exclureId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM produits WHERE reference = :reference';
        $params = ['reference' => trim($reference)];

        if ($exclureId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exclureId;
        }

        $requete = $this->pdo->prepare($sql);
        $requete->execute($params);

        return (int) $requete->fetchColumn() > 0;
    }

    public function categorieActiveExiste(int $categorieId): bool
    {
        $requete = $this->pdo->prepare("
            SELECT COUNT(*) FROM categories
            WHERE id = :id AND actif = 1 AND date_suppression IS NULL
        ");
        $requete->execute(['id' => $categorieId]);

        return (int) $requete->fetchColumn() > 0;
    }

    public function fournisseurActifExiste(int $fournisseurId): bool
    {
        $requete = $this->pdo->prepare("
            SELECT COUNT(*) FROM fournisseurs
            WHERE id = :id AND actif = 1 AND date_suppression IS NULL
        ");
        $requete->execute(['id' => $fournisseurId]);

        return (int) $requete->fetchColumn() > 0;
    }

    public function creer(array $donnees): int
    {
        $requete = $this->pdo->prepare("
            INSERT INTO produits (
                categorie_id, fournisseur_id, nom, reference, description,
                prix_achat, prix_vente, unite, seuil_alerte, actif
            ) VALUES (
                :categorie_id, :fournisseur_id, :nom, :reference, :description,
                :prix_achat, :prix_vente, :unite, :seuil_alerte, :actif
            )
        ");

        $requete->execute([
            'categorie_id' => $donnees['categorie_id'],
            'fournisseur_id' => $donnees['fournisseur_id'],
            'nom' => $donnees['nom'],
            'reference' => $donnees['reference'],
            'description' => $donnees['description'],
            'prix_achat' => $donnees['prix_achat'],
            'prix_vente' => $donnees['prix_vente'],
            'unite' => $donnees['unite'],
            'seuil_alerte' => $donnees['seuil_alerte'],
            'actif' => $donnees['actif'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function modifier(int $id, array $donnees): void
    {
        $requete = $this->pdo->prepare("
            UPDATE produits
            SET categorie_id = :categorie_id,
                fournisseur_id = :fournisseur_id,
                nom = :nom,
                reference = :reference,
                description = :description,
                prix_achat = :prix_achat,
                prix_vente = :prix_vente,
                unite = :unite,
                seuil_alerte = :seuil_alerte,
                actif = :actif
            WHERE id = :id
        ");

        $requete->execute([
            'categorie_id' => $donnees['categorie_id'],
            'fournisseur_id' => $donnees['fournisseur_id'],
            'nom' => $donnees['nom'],
            'reference' => $donnees['reference'],
            'description' => $donnees['description'],
            'prix_achat' => $donnees['prix_achat'],
            'prix_vente' => $donnees['prix_vente'],
            'unite' => $donnees['unite'],
            'seuil_alerte' => $donnees['seuil_alerte'],
            'actif' => $donnees['actif'],
            'id' => $id,
        ]);
    }

    public function changerStatut(int $id, bool $actif): void
    {
        $this->pdo->prepare('UPDATE produits SET actif = :actif WHERE id = :id')
            ->execute(['actif' => $actif ? 1 : 0, 'id' => $id]);
    }

    public function supprimerLogiquement(int $id): void
    {
        $this->pdo->prepare("
            UPDATE produits
            SET date_suppression = CURRENT_TIMESTAMP,
                actif = 0
            WHERE id = :id
        ")->execute(['id' => $id]);
    }

    public function restaurer(int $id): void
    {
        $this->pdo->prepare("
            UPDATE produits
            SET date_suppression = NULL,
                actif = 1
            WHERE id = :id
        ")->execute(['id' => $id]);
    }

    /**
     * Produits actifs non supprimés, avec stock (listes déroulantes des mouvements/ventes).
     *
     * @return array<int, Produit>
     */
    public function actifs(): array
    {
        $requete = $this->pdo->query("
            SELECT p.*,
                   c.nom AS categorie_nom,
                   f.nom AS fournisseur_nom,
                   COALESCE(s.quantite_disponible, 0) AS quantite_disponible,
                   COALESCE(e.etat_stock, 'rupture') AS etat_stock
            FROM produits p
            INNER JOIN categories c ON c.id = p.categorie_id
            LEFT JOIN fournisseurs f ON f.id = p.fournisseur_id
            LEFT JOIN vue_stock s ON s.produit_id = p.id
            LEFT JOIN vue_etat_stock e ON e.produit_id = p.id
            WHERE p.actif = 1
              AND p.date_suppression IS NULL
            ORDER BY p.nom ASC
        ");

        return array_map(
            static fn (array $ligne): Produit => Produit::fromRow($ligne),
            $requete->fetchAll()
        );
    }

    /**
     * Produits en stock faible ou en rupture (staff).
     *
     * @return array<int, Produit>
     */
    public function enAlerte(int $limite = 10): array
    {
        $requete = $this->pdo->prepare("
            SELECT p.*,
                   c.nom AS categorie_nom,
                   f.nom AS fournisseur_nom,
                   COALESCE(s.quantite_disponible, 0) AS quantite_disponible,
                   COALESCE(e.etat_stock, 'rupture') AS etat_stock
            FROM produits p
            INNER JOIN categories c ON c.id = p.categorie_id
            LEFT JOIN fournisseurs f ON f.id = p.fournisseur_id
            LEFT JOIN vue_stock s ON s.produit_id = p.id
            LEFT JOIN vue_etat_stock e ON e.produit_id = p.id
            WHERE p.date_suppression IS NULL
              AND p.actif = 1
              AND COALESCE(e.etat_stock, 'rupture') IN ('stock_faible', 'rupture')
            ORDER BY COALESCE(s.quantite_disponible, 0) ASC, p.nom ASC
            LIMIT :limite
        ");
        $requete->bindValue(':limite', $limite, PDO::PARAM_INT);
        $requete->execute();

        return array_map(
            static fn (array $ligne): Produit => Produit::fromRow($ligne),
            $requete->fetchAll()
        );
    }

    /**
     * Catégories non supprimées pour le filtre de la liste.
     *
     * @return array<int, array{id: int, nom: string}>
     */
    public function categoriesFiltre(): array
    {
        $requete = $this->pdo->query("
            SELECT id, nom FROM categories
            WHERE date_suppression IS NULL
            ORDER BY nom ASC
        ");

        return array_map(
            static fn (array $ligne): array => [
                'id' => (int) $ligne['id'],
                'nom' => (string) $ligne['nom'],
            ],
            $requete->fetchAll()
        );
    }

    /**
     * Fournisseurs non supprimés pour le filtre de la liste.
     *
     * @return array<int, array{id: int, nom: string}>
     */
    public function fournisseursFiltre(): array
    {
        $requete = $this->pdo->query("
            SELECT id, nom FROM fournisseurs
            WHERE date_suppression IS NULL
            ORDER BY nom ASC
        ");

        return array_map(
            static fn (array $ligne): array => [
                'id' => (int) $ligne['id'],
                'nom' => (string) $ligne['nom'],
            ],
            $requete->fetchAll()
        );
    }

    /**
     * @param array{q?: string, categorie?: string, fournisseur?: string, etat?: string, actif?: string} $filtres
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function construireWhere(array $filtres): array
    {
        $conditions = ['p.date_suppression IS NULL'];
        $params = [];

        $recherche = trim((string) ($filtres['q'] ?? ''));

        if ($recherche !== '') {
            $conditions[] = '(p.nom LIKE :q1 OR p.reference LIKE :q2 OR p.description LIKE :q3)';
            $motif = '%' . $recherche . '%';
            $params['q1'] = $motif;
            $params['q2'] = $motif;
            $params['q3'] = $motif;
        }

        $categorie = (string) ($filtres['categorie'] ?? '');

        if ($categorie !== '' && ctype_digit($categorie)) {
            $conditions[] = 'p.categorie_id = :categorie';
            $params['categorie'] = (int) $categorie;
        }

        $fournisseur = (string) ($filtres['fournisseur'] ?? '');

        if ($fournisseur !== '' && ctype_digit($fournisseur)) {
            $conditions[] = 'p.fournisseur_id = :fournisseur';
            $params['fournisseur'] = (int) $fournisseur;
        }

        $etat = (string) ($filtres['etat'] ?? '');

        if (in_array($etat, ['rupture', 'stock_faible', 'disponible'], true)) {
            $conditions[] = "COALESCE(e.etat_stock, 'rupture') = :etat";
            $params['etat'] = $etat;
        }

        $actif = (string) ($filtres['actif'] ?? '');

        if ($actif === '1' || $actif === '0') {
            $conditions[] = 'p.actif = :actif';
            $params['actif'] = (int) $actif;
        }

        return [' WHERE ' . implode(' AND ', $conditions), $params];
    }
}