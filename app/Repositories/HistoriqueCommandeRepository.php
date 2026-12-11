<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class HistoriqueCommandeRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Construit les conditions SQL à partir des filtres.
     */
    private function construireConditions(array $filtres): array
    {
        $conditions = [];
        $parametres = [];

        if (!empty($filtres['reference'])) {
            $conditions[] = 'c.reference LIKE :reference';
            $parametres['reference'] = '%' . $filtres['reference'] . '%';
        }

        if (!empty($filtres['ancien_statut'])) {
            $conditions[] = 'h.ancien_statut = :ancien_statut';
            $parametres['ancien_statut'] = $filtres['ancien_statut'];
        }

        if (!empty($filtres['nouveau_statut'])) {
            $conditions[] = 'h.nouveau_statut = :nouveau_statut';
            $parametres['nouveau_statut'] = $filtres['nouveau_statut'];
        }

        if (!empty($filtres['utilisateur_id'])) {
            $conditions[] = 'h.utilisateur_id = :utilisateur_id';
            $parametres['utilisateur_id'] = (int) $filtres['utilisateur_id'];
        }

        if (!empty($filtres['date_debut'])) {
            $conditions[] = 'date(h.date_creation) >= :date_debut';
            $parametres['date_debut'] = $filtres['date_debut'];
        }

        if (!empty($filtres['date_fin'])) {
            $conditions[] = 'date(h.date_creation) <= :date_fin';
            $parametres['date_fin'] = $filtres['date_fin'];
        }

        $sql = $conditions
            ? ' WHERE ' . implode(' AND ', $conditions)
            : '';

        return [$sql, $parametres];
    }

    /**
     * Compte les historiques correspondant aux filtres.
     */
    public function compter(array $filtres): int
    {
        [$where, $parametres] = $this->construireConditions($filtres);

        $sql = "
            SELECT COUNT(*)
            FROM historique_statuts_commandes h
            INNER JOIN commandes c ON c.id = h.commande_id
            LEFT JOIN utilisateurs u ON u.id = h.utilisateur_id
            $where
        ";

        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return (int) $requete->fetchColumn();
    }

    /**
     * Liste les historiques avec pagination.
     */
    public function lister(
        array $filtres,
        int $limite,
        int $offset
    ): array {
        [$where, $parametres] = $this->construireConditions($filtres);

        $sql = "
            SELECT
                h.id,
                h.commande_id,
                c.reference AS reference_commande,
                h.ancien_statut,
                h.nouveau_statut,
                h.utilisateur_id,
                COALESCE(u.nom, 'Utilisateur supprimé') AS utilisateur_nom,
                h.date_creation
            FROM historique_statuts_commandes h
            INNER JOIN commandes c ON c.id = h.commande_id
            LEFT JOIN utilisateurs u ON u.id = h.utilisateur_id
            $where
            ORDER BY h.date_creation DESC, h.id DESC
            LIMIT :limite OFFSET :offset
        ";

        $requete = $this->pdo->prepare($sql);

        foreach ($parametres as $nom => $valeur) {
            $requete->bindValue(':' . $nom, $valeur);
        }

        $requete->bindValue(':limite', $limite, PDO::PARAM_INT);
        $requete->bindValue(':offset', $offset, PDO::PARAM_INT);

        $requete->execute();

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Liste les utilisateurs pour le filtre.
     */
    public function listerUtilisateurs(): array
    {
        $requete = $this->pdo->query("
            SELECT id, nom
            FROM utilisateurs
            ORDER BY nom ASC
        ");

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }
}
