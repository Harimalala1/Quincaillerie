<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Fournisseur;
use PDO;

final class FournisseurRepository
{
    /** Colonnes autorisées pour le tri (liste blanche). */
    public const COLONNES_TRI = [
        'nom' => 'f.nom',
        'telephone' => 'f.telephone',
        'email' => 'f.email',
        'nombre_produits' => 'nombre_produits',
        'actif' => 'f.actif',
        'date_modification' => 'f.date_modification',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array{q?: string, actif?: string} $filtres
     * @return array<int, Fournisseur>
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
            SELECT f.*,
                   (
                       SELECT COUNT(*)
                       FROM produits p
                       WHERE p.fournisseur_id = f.id
                         AND p.date_suppression IS NULL
                   ) AS nombre_produits
            FROM fournisseurs f
            {$where}
            ORDER BY {$colonne} {$sens}, f.id ASC
            LIMIT :limite OFFSET :offset
        ");

        foreach ($params as $cle => $valeur) {
            $requete->bindValue(':' . $cle, $valeur);
        }

        $requete->bindValue(':limite', $limite, PDO::PARAM_INT);
        $requete->bindValue(':offset', $offset, PDO::PARAM_INT);
        $requete->execute();

        return array_map(
            static fn (array $ligne): Fournisseur => Fournisseur::fromRow($ligne),
            $requete->fetchAll()
        );
    }

    /**
     * @param array{q?: string, actif?: string} $filtres
     */
    public function compter(array $filtres): int
    {
        [$where, $params] = $this->construireWhere($filtres);

        $requete = $this->pdo->prepare("SELECT COUNT(*) FROM fournisseurs f {$where}");
        $requete->execute($params);

        return (int) $requete->fetchColumn();
    }

    public function trouverParId(int $id): ?Fournisseur
    {
        $requete = $this->pdo->prepare("
            SELECT f.*,
                   (
                       SELECT COUNT(*)
                       FROM produits p
                       WHERE p.fournisseur_id = f.id
                         AND p.date_suppression IS NULL
                   ) AS nombre_produits
            FROM fournisseurs f
            WHERE f.id = :id
            LIMIT 1
        ");
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : Fournisseur::fromRow($ligne);
    }

    public function nomExiste(string $nom, ?int $exclureId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM fournisseurs WHERE nom = :nom AND date_suppression IS NULL';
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
            INSERT INTO fournisseurs (nom, telephone, email, adresse, description, actif)
            VALUES (:nom, :telephone, :email, :adresse, :description, :actif)
        ");

        $requete->execute([
            'nom' => $donnees['nom'],
            'telephone' => $donnees['telephone'],
            'email' => $donnees['email'],
            'adresse' => $donnees['adresse'],
            'description' => $donnees['description'],
            'actif' => $donnees['actif'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function modifier(int $id, array $donnees): void
    {
        $requete = $this->pdo->prepare("
            UPDATE fournisseurs
            SET nom = :nom,
                telephone = :telephone,
                email = :email,
                adresse = :adresse,
                description = :description,
                actif = :actif
            WHERE id = :id
        ");

        $requete->execute([
            'nom' => $donnees['nom'],
            'telephone' => $donnees['telephone'],
            'email' => $donnees['email'],
            'adresse' => $donnees['adresse'],
            'description' => $donnees['description'],
            'actif' => $donnees['actif'],
            'id' => $id,
        ]);
    }

    public function changerStatut(int $id, bool $actif): void
    {
        $this->pdo->prepare('UPDATE fournisseurs SET actif = :actif WHERE id = :id')
            ->execute(['actif' => $actif ? 1 : 0, 'id' => $id]);
    }

    public function supprimerLogiquement(int $id): void
    {
        $this->pdo->prepare("
            UPDATE fournisseurs
            SET date_suppression = CURRENT_TIMESTAMP,
                actif = 0
            WHERE id = :id
        ")->execute(['id' => $id]);
    }

    public function restaurer(int $id): void
    {
        $this->pdo->prepare("
            UPDATE fournisseurs
            SET date_suppression = NULL,
                actif = 1
            WHERE id = :id
        ")->execute(['id' => $id]);
    }

    public function compterProduitsActifs(int $fournisseurId): int
    {
        $requete = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM produits
            WHERE fournisseur_id = :fournisseur_id
              AND date_suppression IS NULL
        ");
        $requete->execute(['fournisseur_id' => $fournisseurId]);

        return (int) $requete->fetchColumn();
    }

    /**
     * Produits associés (pour la fiche fournisseur).
     *
     * @return array<int, array<string, mixed>>
     */
    public function produitsAssocies(int $fournisseurId): array
    {
        $requete = $this->pdo->prepare("
            SELECT p.id,
                   p.nom,
                   p.reference,
                   p.prix_vente,
                   p.unite,
                   COALESCE(s.quantite_disponible, 0) AS quantite_disponible,
                   COALESCE(e.etat_stock, 'rupture') AS etat_stock
            FROM produits p
            LEFT JOIN vue_stock s ON s.produit_id = p.id
            LEFT JOIN vue_etat_stock e ON e.produit_id = p.id
            WHERE p.fournisseur_id = :fournisseur_id
              AND p.date_suppression IS NULL
            ORDER BY p.nom ASC
        ");
        $requete->execute(['fournisseur_id' => $fournisseurId]);

        return $requete->fetchAll();
    }

    /**
     * Fournisseurs actifs pour les listes déroulantes.
     *
     * @return array<int, Fournisseur>
     */
    public function actifs(): array
    {
        $requete = $this->pdo->query("
            SELECT *
            FROM fournisseurs
            WHERE actif = 1
              AND date_suppression IS NULL
            ORDER BY nom ASC
        ");

        return array_map(
            static fn (array $ligne): Fournisseur => Fournisseur::fromRow($ligne),
            $requete->fetchAll()
        );
    }

    /**
     * @param array{q?: string, actif?: string} $filtres
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function construireWhere(array $filtres): array
    {
        $conditions = ['f.date_suppression IS NULL'];
        $params = [];

        $recherche = trim((string) ($filtres['q'] ?? ''));

        if ($recherche !== '') {
            $conditions[] = '(f.nom LIKE :q1 OR f.email LIKE :q2 OR f.telephone LIKE :q3)';
            $motif = '%' . $recherche . '%';
            $params['q1'] = $motif;
            $params['q2'] = $motif;
            $params['q3'] = $motif;
        }

        $actif = (string) ($filtres['actif'] ?? '');

        if ($actif === '1' || $actif === '0') {
            $conditions[] = 'f.actif = :actif';
            $params['actif'] = (int) $actif;
        }

        return [' WHERE ' . implode(' AND ', $conditions), $params];
    }
}