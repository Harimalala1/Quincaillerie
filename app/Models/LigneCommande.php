<?php

declare(strict_types=1);

namespace App\Models;

final class LigneCommande
{
    public function __construct(
        public readonly int $id,
        public readonly int $commandeId,
        public readonly int $produitId,
        public readonly float $quantite,
        public readonly int $prixUnitaire,
        public readonly int $montantLigne,
        public readonly string $nomProduit,
        public readonly ?string $produitReference = null,
        public readonly ?string $unite = null,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['commande_id'],
            (int) $row['produit_id'],
            (float) $row['quantite'],
            (int) $row['prix_unitaire'],
            (int) $row['montant_ligne'],
            (string) $row['nom_produit'],
            isset($row['produit_reference']) ? (string) $row['produit_reference'] : null,
            isset($row['unite']) ? (string) $row['unite'] : null,
        );
    }
}