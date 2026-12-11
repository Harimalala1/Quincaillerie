<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\MouvementStock;
use App\Models\Produit;
use PDO;

final class MouvementStockRepository
{
    /** Colonnes autorisées pour le tri (liste blanche). */
    public const COLONNES_TRI = [
        'date_mouvement' => 'm.date_mouvement',
        'produit' => 'p.nom',
        'type' => 'm.type_mouvement',
        'quantite' => 'm.quantite',
        'utilisateur' => 'u.nom',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array{q?: string, produit?: string, type?: string, categorie?: string,
     *              fournisseur?: string, utilisateur?: string,
     *              date_debut?: string, date_fin?: string} $filtres
     * @return array<int, MouvementStock>
     */
    public function paginer(
        array $filtres,
        string $tri,
        string $direction,
        int $limite,
        int $offset
    ): array {
        [$where, $params] = $this->construireWhere($filtres);

        $colonne = self::COLONNES_TRI[$tri] ?? self::COLONNES_TRI['date_mouvement'];
        $sens = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $requete = $this->pdo->prepare("
            SELECT m.*,
                   p.nom AS produit_nom,
                   p.reference AS produit_reference,
                   p.unite AS unite,
                   c.nom AS categorie_nom,
                   f.nom AS fournisseur_nom,
                   u.nom AS utilisateur_nom,
                   cmd.reference AS commande_reference
            FROM mouvements_stock m
            INNER JOIN produits p ON p.id = m.produit_id
            INNER JOIN categories c ON c.id = p.categorie_id
            LEFT JOIN fournisseurs f ON f.id = p.fournisseur_id
            INNER JOIN utilisateurs u ON u.id = m.utilisateur_id
            LEFT JOIN commandes cmd ON cmd.id = m.commande_id
            {$where}
            ORDER BY {$colonne} {$sens}, m.id DESC
            LIMIT :limite OFFSET :offset
        ");

        foreach ($params as $cle => $valeur) {
            $requete->bindValue(':' . $cle, $valeur);
        }

        $requete->bindValue(':limite', $limite, PDO::PARAM_INT);
        $requete->bindValue(':offset', $offset, PDO::PARAM_INT);
        $requete->execute();

        return array_map(
            static fn (array $ligne): MouvementStock => MouvementStock::fromRow($ligne),
            $requete->fetchAll()
        );
    }

    /**
     * @param array{q?: string, produit?: string, type?: string, categorie?: string,
     *              fournisseur?: string, utilisateur?: string,
     *              date_debut?: string, date_fin?: string} $filtres
     */
    public function compter(array $filtres): int
    {
        [$where, $params] = $this->construireWhere($filtres);

        $requete = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM mouvements_stock m
            INNER JOIN produits p ON p.id = m.produit_id
            INNER JOIN categories c ON c.id = p.categorie_id
            LEFT JOIN fournisseurs f ON f.id = p.fournisseur_id
            INNER JOIN utilisateurs u ON u.id = m.utilisateur_id
            {$where}
        ");
        $requete->execute($params);

        return (int) $requete->fetchColumn();
    }

    public function trouverParId(int $id): ?MouvementStock
    {
        $requete = $this->pdo->prepare("
            SELECT m.*,
                   p.nom AS produit_nom,
                   p.reference AS produit_reference,
                   p.unite AS unite,
                   c.nom AS categorie_nom,
                   f.nom AS fournisseur_nom,
                   u.nom AS utilisateur_nom,
                   cmd.reference AS commande_reference
            FROM mouvements_stock m
            INNER JOIN produits p ON p.id = m.produit_id
            INNER JOIN categories c ON c.id = p.categorie_id
            LEFT JOIN fournisseurs f ON f.id = p.fournisseur_id
            INNER JOIN utilisateurs u ON u.id = m.utilisateur_id
            LEFT JOIN commandes cmd ON cmd.id = m.commande_id
            WHERE m.id = :id
            LIMIT 1
        ");
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : MouvementStock::fromRow($ligne);
    }

    /**
     * @param array{produit_id: int, utilisateur_id: int, commande_id: ?int,
     *              type_mouvement: string, quantite: float, cout_unitaire: ?int,
     *              motif: string, reference_document: ?string, date_mouvement: string} $donnees
     */
    public function creer(array $donnees): int
    {
        $requete = $this->pdo->prepare("
            INSERT INTO mouvements_stock (
                produit_id, utilisateur_id, commande_id, type_mouvement,
                quantite, cout_unitaire, motif, reference_document, date_mouvement
            ) VALUES (
                :produit_id, :utilisateur_id, :commande_id, :type_mouvement,
                :quantite, :cout_unitaire, :motif, :reference_document, :date_mouvement
            )
        ");

        $requete->execute([
            'produit_id' => $donnees['produit_id'],
            'utilisateur_id' => $donnees['utilisateur_id'],
            'commande_id' => $donnees['commande_id'],
            'type_mouvement' => $donnees['type_mouvement'],
            'quantite' => $donnees['quantite'],
            'cout_unitaire' => $donnees['cout_unitaire'],
            'motif' => $donnees['motif'],
            'reference_document' => $donnees['reference_document'],
            'date_mouvement' => $donnees['date_mouvement'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function stockDisponible(int $produitId): float
    {
        $requete = $this->pdo->prepare(
            'SELECT quantite_disponible FROM vue_stock WHERE produit_id = :id'
        );
        $requete->execute(['id' => $produitId]);

        return (float) ($requete->fetchColumn() ?: 0);
    }

    public function aDesMouvements(int $produitId): bool
    {
        $requete = $this->pdo->prepare(
            'SELECT COUNT(*) FROM mouvements_stock WHERE produit_id = :id'
        );
        $requete->execute(['id' => $produitId]);

        return (int) $requete->fetchColumn() > 0;
    }

    /**
     * Produits actifs n'ayant encore aucun mouvement (initialisation possible).
     *
     * @return array<int, Produit>
     */
    public function produitsInitialisables(): array
    {
        $requete = $this->pdo->query("
            SELECT p.*,
                   c.nom AS categorie_nom,
                   f.nom AS fournisseur_nom,
                   COALESCE(s.quantite_disponible, 0) AS quantite_disponible,
                   'rupture' AS etat_stock
            FROM produits p
            INNER JOIN categories c ON c.id = p.categorie_id
            LEFT JOIN fournisseurs f ON f.id = p.fournisseur_id
            LEFT JOIN vue_stock s ON s.produit_id = p.id
            WHERE p.actif = 1
              AND p.date_suppression IS NULL
              AND NOT EXISTS (
                  SELECT 1 FROM mouvements_stock m WHERE m.produit_id = p.id
              )
            ORDER BY p.nom ASC
        ");

        return array_map(
            static fn (array $ligne): Produit => Produit::fromRow($ligne),
            $requete->fetchAll()
        );
    }

    /**
     * Utilisateurs staff pour le filtre « opérateur ».
     *
     * @return array<int, array{id: int, nom: string}>
     */
    public function utilisateursFiltre(): array
    {
        $requete = $this->pdo->query("
            SELECT id, nom FROM utilisateurs
            WHERE role IN ('administrateur', 'gestionnaire')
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
     * @param array<string, string> $filtres
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function construireWhere(array $filtres): array
    {
        $conditions = [];
        $params = [];

        $recherche = trim((string) ($filtres['q'] ?? ''));

        if ($recherche !== '') {
            $conditions[] = '(p.nom LIKE :q1 OR p.reference LIKE :q2 OR m.motif LIKE :q3 OR m.reference_document LIKE :q4)';
            $motif = '%' . $recherche . '%';
            $params['q1'] = $motif;
            $params['q2'] = $motif;
            $params['q3'] = $motif;
            $params['q4'] = $motif;
        }

        $produit = (string) ($filtres['produit'] ?? '');

        if ($produit !== '' && ctype_digit($produit)) {
            $conditions[] = 'm.produit_id = :produit';
            $params['produit'] = (int) $produit;
        }

        $type = (string) ($filtres['type'] ?? '');

        if (in_array($type, ['initialisation', 'entree', 'sortie'], true)) {
            $conditions[] = 'm.type_mouvement = :type';
            $params['type'] = $type;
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

        $utilisateur = (string) ($filtres['utilisateur'] ?? '');

        if ($utilisateur !== '' && ctype_digit($utilisateur)) {
            $conditions[] = 'm.utilisateur_id = :utilisateur';
            $params['utilisateur'] = (int) $utilisateur;
        }

        $debut = (string) ($filtres['date_debut'] ?? '');

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $debut) === 1) {
            $conditions[] = 'm.date_mouvement >= :debut';
            $params['debut'] = $debut . ' 00:00:00';
        }

        $fin = (string) ($filtres['date_fin'] ?? '');

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fin) === 1) {
            $conditions[] = 'm.date_mouvement <= :fin';
            $params['fin'] = $fin . ' 23:59:59';
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return [$where, $params];
    }
}