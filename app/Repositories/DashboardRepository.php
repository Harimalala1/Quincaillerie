<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class DashboardRepository
{
    public function __construct(private readonly PDO $pdo) {}

    /** @return array<string, int|float> */
    public function statistiques(): array
    {
        $stats = [
            'produits' => 0, 'categories' => 0, 'fournisseurs' => 0,
            'utilisateurs' => 0, 'stock_total' => 0, 'alertes' => 0,
            'commandes_attente' => 0,
        ];
        $stats['produits'] = (int) $this->pdo->query("SELECT COUNT(*) FROM produits WHERE actif = 1")->fetchColumn();
        $stats['categories'] = (int) $this->pdo->query("SELECT COUNT(*) FROM categories WHERE actif = 1")->fetchColumn();
        $stats['fournisseurs'] = (int) $this->pdo->query("SELECT COUNT(*) FROM fournisseurs WHERE actif = 1")->fetchColumn();
        $stats['utilisateurs'] = (int) $this->pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE actif = 1")->fetchColumn();
        $stats['stock_total'] = (float) $this->pdo->query("SELECT COALESCE(SUM(s.quantite_disponible), 0) FROM vue_stock s JOIN produits p ON p.id = s.produit_id WHERE p.actif = 1")->fetchColumn();
        $stats['alertes'] = (int) $this->pdo->query("SELECT COUNT(*) FROM vue_etat_stock s JOIN produits p ON p.id = s.produit_id WHERE p.actif = 1 AND s.quantite_disponible <= s.seuil_alerte")->fetchColumn();
        $stats['commandes_attente'] = (int) $this->pdo->query("SELECT COUNT(*) FROM commandes WHERE statut IN ('en_attente','confirmee')")->fetchColumn();
        return $stats;
    }

    /** @return array<int, array<string, mixed>> */
    public function alertesStock(int $limite = 8): array
    {
        $q = $this->pdo->prepare("SELECT s.produit_id AS id, s.nom_produit AS nom, s.reference, s.quantite_disponible AS stock, s.seuil_alerte, p.unite FROM vue_stock s JOIN produits p ON p.id = s.produit_id WHERE p.actif = 1 AND s.quantite_disponible <= s.seuil_alerte ORDER BY s.quantite_disponible ASC, s.nom_produit ASC LIMIT :limite");
        $q->bindValue(':limite', $limite, PDO::PARAM_INT); $q->execute();
        return $q->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function mouvementsRecents(int $limite = 8): array
    {
        $q = $this->pdo->prepare("SELECT m.type_mouvement, m.quantite, m.date_mouvement, p.nom, p.reference FROM mouvements_stock m JOIN produits p ON p.id = m.produit_id ORDER BY m.date_mouvement DESC LIMIT :limite");
        $q->bindValue(':limite', $limite, PDO::PARAM_INT); $q->execute();
        return $q->fetchAll();
    }
}
