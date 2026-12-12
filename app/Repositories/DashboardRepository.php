<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class DashboardRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array<string, int|float>
     */
    public function statistiques(string $periode = 'mois'): array
    {
        // Expressions SQLite choisies uniquement parmi les périodes autorisées.
        [$debut, $fin] = $this->bornesPeriode($periode);

        $stats = [];

        // Nombre total de produits actifs.
        $stats['produits'] = (int) $this->pdo->query("
            SELECT COUNT(*)
            FROM produits
            WHERE actif = 1
              AND date_suppression IS NULL
        ")->fetchColumn();

        // Quantité totale disponible en stock.
        $stats['stock_total'] = (float) $this->pdo->query("
            SELECT COALESCE(SUM(s.quantite_disponible), 0)
            FROM vue_stock s
            INNER JOIN produits p ON p.id = s.produit_id
            WHERE p.actif = 1
              AND p.date_suppression IS NULL
        ")->fetchColumn();

        // Nombre de produits en stock faible ou en rupture.
        $stats['alertes'] = (int) $this->pdo->query("
            SELECT COUNT(*)
            FROM vue_etat_stock s
            INNER JOIN produits p ON p.id = s.produit_id
            WHERE p.actif = 1
              AND p.date_suppression IS NULL
              AND s.etat_stock IN ('rupture', 'stock_faible')
        ")->fetchColumn();

        // Commandes à traiter.
        $stats['commandes_attente'] = (int) $this->pdo->query("
            SELECT COUNT(*)
            FROM commandes
            WHERE statut IN ('en_attente', 'confirmee')
        ")->fetchColumn();

        // Commandes créées aujourd'hui, hors brouillons et annulations.
        $stats['commandes_du_jour'] = (int) $this->pdo->query("
            SELECT COUNT(*)
            FROM commandes
            WHERE date(date_creation) = date('now')
              AND statut NOT IN ('brouillon', 'annulee')
        ")->fetchColumn();

        // Chiffre d'affaires : commandes livrées pendant la période.
        $sqlChiffreAffaires = "
            SELECT COALESCE(SUM(v.montant_total), 0)
            FROM vue_total_commandes v
            WHERE v.statut = 'livree'
              AND date(v.date_creation) >= {$debut}
              AND date(v.date_creation) < {$fin}
        ";

        $stats['chiffre_affaires'] = (float) $this->pdo
            ->query($sqlChiffreAffaires)
            ->fetchColumn();

        // Valeur d'achat du stock disponible.
        $stats['valeur_achat_stock'] = (float) $this->pdo->query("
            SELECT COALESCE(
                SUM(s.quantite_disponible * p.prix_achat),
                0
            )
            FROM vue_stock s
            INNER JOIN produits p ON p.id = s.produit_id
            WHERE p.actif = 1
              AND p.date_suppression IS NULL
        ")->fetchColumn();

        // Valeur commerciale du stock disponible.
        $stats['valeur_vente_stock'] = (float) $this->pdo->query("
            SELECT COALESCE(
                SUM(s.quantite_disponible * p.prix_vente),
                0
            )
            FROM vue_stock s
            INNER JOIN produits p ON p.id = s.produit_id
            WHERE p.actif = 1
              AND p.date_suppression IS NULL
        ")->fetchColumn();

        return $stats;
    }

    /**
     * Retourne les expressions de début et de fin de période SQLite.
     *
     * @return array{0: string, 1: string}
     */
    private function bornesPeriode(string $periode): array
    {
        return match ($periode) {
            'jour' => [
                "date('now')",
                "date('now', '+1 day')",
            ],
            'semaine' => [
                "date('now', '-6 days')",
                "date('now', '+1 day')",
            ],
            'annee' => [
                "date('now', 'start of year')",
                "date('now', 'start of year', '+1 year')",
            ],
            default => [
                "date('now', 'start of month')",
                "date('now', 'start of month', '+1 month')",
            ],
        };
    }

    /**
     * Produits en rupture ou en stock faible.
     *
     * @return array<int, array<string, mixed>>
     */
    public function alertesStock(int $limite = 10): array
    {
        $q = $this->pdo->prepare("
            SELECT
                s.produit_id AS id,
                s.nom_produit AS nom,
                s.reference,
                s.quantite_disponible AS stock,
                s.seuil_alerte,
                s.etat_stock,
                p.unite
            FROM vue_etat_stock s
            INNER JOIN produits p ON p.id = s.produit_id
            WHERE p.actif = 1
              AND p.date_suppression IS NULL
              AND s.etat_stock IN ('rupture', 'stock_faible')
            ORDER BY
                CASE s.etat_stock
                    WHEN 'rupture' THEN 0
                    ELSE 1
                END,
                s.quantite_disponible ASC,
                s.nom_produit ASC
            LIMIT :limite
        ");

        $q->bindValue(':limite', $limite, PDO::PARAM_INT);
        $q->execute();

        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Derniers mouvements de stock.
     *
     * @return array<int, array<string, mixed>>
     */
    public function mouvementsRecents(int $limite = 10): array
    {
        $q = $this->pdo->prepare("
            SELECT
                m.type_mouvement,
                m.quantite,
                m.date_mouvement,
                m.motif,
                m.reference_document,
                p.nom,
                p.reference,
                p.unite
            FROM mouvements_stock m
            INNER JOIN produits p ON p.id = m.produit_id
            ORDER BY m.date_mouvement DESC, m.id DESC
            LIMIT :limite
        ");

        $q->bindValue(':limite', $limite, PDO::PARAM_INT);
        $q->execute();

        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    
    /**
     * Nombre total de commandes en retard.
     */
    public function nombreCommandesEnRetard(): int
    {
        $requete = $this->pdo->query("
            SELECT COUNT(*)
            FROM commandes
            WHERE statut IN ('en_attente', 'confirmee')
            AND datetime(date_creation) <= datetime('now', '-7 days')
        ");

        return (int) $requete->fetchColumn();
    }

    /**
     * Liste des commandes en retard.
     *
     * @return array<int, array<string, mixed>>
     */
    public function commandesEnRetard(int $limite = 10): array
    {
        $requete = $this->pdo->prepare("
            SELECT
                id,
                reference,
                statut,
                date_creation
            FROM commandes
            WHERE statut IN ('en_attente', 'confirmee')
            AND datetime(date_creation) <= datetime('now', '-7 days')
            ORDER BY datetime(date_creation) ASC
            LIMIT :limite
        ");

        $requete->bindValue(':limite', $limite, PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }
        
    
}
