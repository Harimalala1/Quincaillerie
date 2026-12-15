<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Commande;
use App\Models\LigneCommande;
use PDO;

final class CommandeRepository
{
    /** Colonnes autorisées pour le tri de la liste client. */
    public const COLONNES_TRI_CLIENT = [
        'reference' => 'c.reference',
        'date_creation' => 'c.date_creation',
        'statut' => 'c.statut',
        'total' => 'montant_total',
        'articles' => 'nombre_lignes',
    ];

    /** Colonnes autorisées pour le tri de la liste staff. */
    public const COLONNES_TRI_STAFF = [
        'reference' => 'c.reference',
        'client' => 'u.nom',
        'date_creation' => 'c.date_creation',
        'statut' => 'c.statut',
        'total' => 'montant_total',
        'articles' => 'nombre_lignes',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function referenceSuivante(): string
    {
        $annee = date('Y');

        $requete = $this->pdo->prepare(
            "SELECT COUNT(*) FROM commandes WHERE reference LIKE :prefixe"
        );
        $requete->execute(['prefixe' => 'CMD-' . $annee . '-%']);
        $numero = (int) $requete->fetchColumn() + 1;

        return sprintf('CMD-%s-%04d', $annee, $numero);
    }

    public function creer(array $donnees): int
    {
        $requete = $this->pdo->prepare("
            INSERT INTO commandes (
                client_id, reference, statut, commentaire,
                telephone_contact, adresse_livraison
            ) VALUES (
                :client_id, :reference, :statut, :commentaire,
                :telephone_contact, :adresse_livraison
            )
        ");

        $requete->execute([
            'client_id' => $donnees['client_id'],
            'reference' => $donnees['reference'],
            'statut' => $donnees['statut'],
            'commentaire' => $donnees['commentaire'],
            'telephone_contact' => $donnees['telephone_contact'],
            'adresse_livraison' => $donnees['adresse_livraison'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function ajouterLigne(array $donnees): void
    {
        $requete = $this->pdo->prepare("
            INSERT INTO lignes_commande (
                commande_id, produit_id, quantite,
                prix_unitaire, montant_ligne, nom_produit
            ) VALUES (
                :commande_id, :produit_id, :quantite,
                :prix_unitaire, :montant_ligne, :nom_produit
            )
        ");

        $requete->execute([
            'commande_id' => $donnees['commande_id'],
            'produit_id' => $donnees['produit_id'],
            'quantite' => $donnees['quantite'],
            'prix_unitaire' => $donnees['prix_unitaire'],
            'montant_ligne' => $donnees['montant_ligne'],
            'nom_produit' => $donnees['nom_produit'],
        ]);
    }

    public function trouverParId(int $id): ?Commande
    {
        $requete = $this->pdo->prepare("
            SELECT c.*,
                   u.nom AS client_nom,
                   t.nom AS traitee_par_nom,
                   COALESCE(v.montant_total, 0) AS montant_total,
                   (
                       SELECT COUNT(*) FROM lignes_commande l WHERE l.commande_id = c.id
                   ) AS nombre_lignes
            FROM commandes c
            INNER JOIN utilisateurs u ON u.id = c.client_id
            LEFT JOIN utilisateurs t ON t.id = c.traitee_par
            LEFT JOIN vue_total_commandes v ON v.commande_id = c.id
            WHERE c.id = :id
            LIMIT 1
        ");
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : Commande::fromRow($ligne);
    }

    /**
     * @return array<int, LigneCommande>
     */
    public function lignes(int $commandeId): array
    {
        $requete = $this->pdo->prepare("
            SELECT l.*,
                   p.reference AS produit_reference,
                   p.unite AS unite
            FROM lignes_commande l
            INNER JOIN produits p ON p.id = l.produit_id
            WHERE l.commande_id = :commande_id
            ORDER BY l.id ASC
        ");
        $requete->execute(['commande_id' => $commandeId]);

        return array_map(
            static fn (array $ligne): LigneCommande => LigneCommande::fromRow($ligne),
            $requete->fetchAll()
        );
    }

    /**
     * @param array{statut?: string} $filtres
     * @return array<int, Commande>
     */
    public function paginerClient(
        int $clientId,
        array $filtres,
        string $tri,
        string $direction,
        int $limite,
        int $offset
    ): array {
        [$where, $params] = $this->construireWhere($filtres, $clientId);

        $colonne = self::COLONNES_TRI_CLIENT[$tri] ?? self::COLONNES_TRI_CLIENT['date_creation'];
        $sens = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $requete = $this->pdo->prepare("
            SELECT c.*,
                   u.nom AS client_nom,
                   t.nom AS traitee_par_nom,
                   COALESCE(v.montant_total, 0) AS montant_total,
                   (
                       SELECT COUNT(*) FROM lignes_commande l WHERE l.commande_id = c.id
                   ) AS nombre_lignes
            FROM commandes c
            INNER JOIN utilisateurs u ON u.id = c.client_id
            LEFT JOIN utilisateurs t ON t.id = c.traitee_par
            LEFT JOIN vue_total_commandes v ON v.commande_id = c.id
            {$where}
            ORDER BY {$colonne} {$sens}, c.id DESC
            LIMIT :limite OFFSET :offset
        ");

        foreach ($params as $cle => $valeur) {
            $requete->bindValue(':' . $cle, $valeur);
        }

        $requete->bindValue(':limite', $limite, PDO::PARAM_INT);
        $requete->bindValue(':offset', $offset, PDO::PARAM_INT);
        $requete->execute();

        return array_map(
            static fn (array $ligne): Commande => Commande::fromRow($ligne),
            $requete->fetchAll()
        );
    }

    /**
     * @param array{statut?: string} $filtres
     */
    public function compterClient(int $clientId, array $filtres): int
    {
        [$where, $params] = $this->construireWhere($filtres, $clientId);

        $requete = $this->pdo->prepare("SELECT COUNT(*) FROM commandes c {$where}");
        $requete->execute($params);

        return (int) $requete->fetchColumn();
    }

    /**
     * Mise à jour de statut avec garde : le nombre de lignes affectées indique
     * si la transition était encore valide (protection contre le double envoi).
     */
    public function mettreAJourStatut(
        int $id,
        string $nouveauStatut,
        ?int $traitePar = null,
        ?string $ancienStatut = null
    ): bool {
        $sql = 'UPDATE commandes SET statut = :statut, traitee_par = :traitee_par,
                    date_traitement = CURRENT_TIMESTAMP
                WHERE id = :id';

        $params = [
            'statut' => $nouveauStatut,
            'traitee_par' => $traitePar,
            'id' => $id,
        ];

        if ($ancienStatut !== null) {
            $sql .= ' AND statut = :ancien_statut';
            $params['ancien_statut'] = $ancienStatut;
        }

        $requete = $this->pdo->prepare($sql);
        $requete->execute($params);

        return $requete->rowCount() > 0;
    }

    /**
     * Toutes les commandes, pour la liste v1 (sans pagination).
     *
     * @return array<int, Commande>
     */
    public function listerTout(): array
    {
        $requete = $this->pdo->query("
            SELECT c.*,
                   u.nom AS client_nom,
                   t.nom AS traitee_par_nom,
                   COALESCE(v.montant_total, 0) AS montant_total,
                   (
                       SELECT COUNT(*) FROM lignes_commande l WHERE l.commande_id = c.id
                   ) AS nombre_lignes
            FROM commandes c
            INNER JOIN utilisateurs u ON u.id = c.client_id
            LEFT JOIN utilisateurs t ON t.id = c.traitee_par
            LEFT JOIN vue_total_commandes v ON v.commande_id = c.id
            ORDER BY c.id ASC
        ");

        return array_map(
            static fn (array $ligne): Commande => Commande::fromRow($ligne),
            $requete->fetchAll()
        );
    }


    /**
     * @param array{statut?: string} $filtres
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function construireWhere(array $filtres, ?int $clientId = null): array
    {
        $conditions = [];
        $params = [];

        if ($clientId !== null) {
            $conditions[] = 'c.client_id = :client_id';
            $params['client_id'] = $clientId;
        }

        $statut = (string) ($filtres['statut'] ?? '');

        if (array_key_exists($statut, Commande::STATUTS)) {
            $conditions[] = 'c.statut = :statut';
            $params['statut'] = $statut;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return [$where, $params];
    }

    /**
 * Récupère les commandes du personnel avec pagination.
 *
 * @param array{
 *     q?: string,
 *     statut?: string,
 *     client?: string,
 *     date_debut?: string,
 *     date_fin?: string,
 *     retard?: string
 * } $filtres
 *
 * @return array<int, Commande>
 */
    public function paginerStaff(
        array $filtres,
        string $tri,
        string $direction,
        int $limite,
        int $offset
    ): array {
        [$where, $params] = $this->construireWhereStaff($filtres);

        $colonne = self::COLONNES_TRI_STAFF[$tri] ?? null;
        $sens = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        // Sans tri explicite : commandes à traiter d'abord, puis les plus récentes.
        $ordre = $colonne !== null
            ? "{$colonne} {$sens}, c.id DESC"
            : "CASE c.statut
                    WHEN 'en_attente' THEN 1
                    WHEN 'confirmee' THEN 2
                    WHEN 'brouillon' THEN 3
                    WHEN 'livree' THEN 4
                    ELSE 5
                END,
                c.date_creation DESC,
                c.id DESC";

        $requete = $this->pdo->prepare("
            SELECT c.*,
                   u.nom AS client_nom,
                   t.nom AS traitee_par_nom,
                   COALESCE(v.montant_total, 0) AS montant_total,
                   (
                       SELECT COUNT(*) FROM lignes_commande l WHERE l.commande_id = c.id
                   ) AS nombre_lignes
            FROM commandes c
            INNER JOIN utilisateurs u ON u.id = c.client_id
            LEFT JOIN utilisateurs t ON t.id = c.traitee_par
            LEFT JOIN vue_total_commandes v ON v.commande_id = c.id
            {$where}
            ORDER BY {$ordre}
            LIMIT :limite OFFSET :offset
        ");

        foreach ($params as $cle => $valeur) {
            $requete->bindValue(':' . $cle, $valeur);
        }

        $requete->bindValue(':limite', $limite, PDO::PARAM_INT);
        $requete->bindValue(':offset', $offset, PDO::PARAM_INT);
        $requete->execute();

        return array_map(
            static fn (array $ligne): Commande => Commande::fromRow($ligne),
            $requete->fetchAll()
        );
    }

   /**
 * Compte les commandes correspondant aux filtres du personnel.
 *
 * @param array{
 *     q?: string,
 *     statut?: string,
 *     client?: string,
 *     date_debut?: string,
 *     date_fin?: string,
 *     retard?: string
 * } $filtres
 */
    public function compterStaff(array $filtres): int
    {
        [$where, $params] = $this->construireWhereStaff($filtres);
    
        $requete = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM commandes c
            INNER JOIN utilisateurs u ON u.id = c.client_id
            {$where}
        ");
        $requete->execute($params);

        return (int) $requete->fetchColumn();
    }

    /**
     * Clients pour le filtre de la liste staff.
     *
     * @return array<int, array{id: int, nom: string}>
     */
    public function clientsFiltre(): array
    {
        $requete = $this->pdo->query("
            SELECT id, nom FROM utilisateurs
            WHERE role = 'client'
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
 * Construit les conditions SQL pour filtrer les commandes du personnel.
 *
 * @param array{
 *     q?: string,
 *     statut?: string,
 *     client?: string,
 *     date_debut?: string,
 *     date_fin?: string,
 *     retard?: string
 * } $filtres
 *
 * @return array{0: string, 1: array<string, mixed>}
 */
    private function construireWhereStaff(array $filtres): array
    {
        $conditions = [];
        $params = [];

        $recherche = trim((string) ($filtres['q'] ?? ''));
        $retard = (string) ($filtres['retard'] ?? '');

        // Filtrer les commandes en retard de 7 jours ou plus.
        if ($retard === '1') {
            $conditions[] = "
                c.statut IN ('en_attente', 'confirmee')
                AND datetime(c.date_creation) <= datetime('now', '-7 days')
            ";
        }

        if ($recherche !== '') {
            $conditions[] = '(c.reference LIKE :q1 OR u.nom LIKE :q2)';
            $motif = '%' . $recherche . '%';
            $params['q1'] = $motif;
            $params['q2'] = $motif;
        }

        $statut = (string) ($filtres['statut'] ?? '');

        if (array_key_exists($statut, Commande::STATUTS)) {
            $conditions[] = 'c.statut = :statut';
            $params['statut'] = $statut;
        }

        $client = (string) ($filtres['client'] ?? '');

        if ($client !== '' && ctype_digit($client)) {
            $conditions[] = 'c.client_id = :client';
            $params['client'] = (int) $client;
        }

        $debut = (string) ($filtres['date_debut'] ?? '');

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $debut) === 1) {
            $conditions[] = 'c.date_creation >= :debut';
            $params['debut'] = $debut . ' 00:00:00';
        }

        $fin = (string) ($filtres['date_fin'] ?? '');

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fin) === 1) {
            $conditions[] = 'c.date_creation <= :fin';
            $params['fin'] = $fin . ' 23:59:59';
        }

        $where = $conditions === []
            ? ''
            : ' WHERE ' . implode(' AND ', $conditions);

        return [$where, $params];
    }


    /**
     * Enregistre une modification du statut d'une commande.
     */
    public function enregistrerHistoriqueStatut(
        int $commandeId,
        ?string $ancienStatut,
        string $nouveauStatut,
        ?int $utilisateurId
    ): void {
        $requete = $this->pdo->prepare("
            INSERT INTO historique_statuts_commandes (
                commande_id,
                ancien_statut,
                nouveau_statut,
                utilisateur_id
            ) VALUES (
                :commande_id,
                :ancien_statut,
                :nouveau_statut,
                :utilisateur_id
            )
        ");

        $requete->execute([
            'commande_id' => $commandeId,
            'ancien_statut' => $ancienStatut,
            'nouveau_statut' => $nouveauStatut,
            'utilisateur_id' => $utilisateurId,
        ]);
    }

        public function clientExiste(int $id): bool
    {
        $requete = $this->pdo->prepare(
            "SELECT 1 FROM utilisateurs WHERE id = :id AND role = 'client' LIMIT 1"
        );
        $requete->execute(['id' => $id]);

        return $requete->fetchColumn() !== false;
    }

    /**
     * @param array{statut: string, commentaire: ?string, telephone_contact: ?string, adresse_livraison: ?string} $donnees
     */
    public function modifier(int $id, array $donnees): bool
    {
        $requete = $this->pdo->prepare("
            UPDATE commandes
            SET statut = :statut,
                commentaire = :commentaire,
                telephone_contact = :telephone_contact,
                adresse_livraison = :adresse_livraison,
                date_modification = CURRENT_TIMESTAMP
            WHERE id = :id
        ");

        $requete->execute([
            'statut' => $donnees['statut'],
            'commentaire' => $donnees['commentaire'],
            'telephone_contact' => $donnees['telephone_contact'],
            'adresse_livraison' => $donnees['adresse_livraison'],
            'id' => $id,
        ]);

        return $requete->rowCount() > 0;
    }

    public function supprimer(int $id): bool
    {
        $requete = $this->pdo->prepare('DELETE FROM commandes WHERE id = :id');
        $requete->execute(['id' => $id]);

        return $requete->rowCount() > 0;
    }

}