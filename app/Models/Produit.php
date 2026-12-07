<?php

declare(strict_types=1);

namespace App\Models;

final class Produit
{
    public const UNITES = [
        'piece' => 'Pièce',
        'sac' => 'Sac',
        'kg' => 'Kilogramme',
        'litre' => 'Litre',
        'metre' => 'Mètre',
        'rouleau' => 'Rouleau',
        'boite' => 'Boîte',
        'pot' => 'Pot',
        'carton' => 'Carton',
    ];

    public function __construct(
        public readonly int $id,
        public readonly int $categorieId,
        public readonly ?int $fournisseurId,
        public readonly string $nom,
        public readonly string $reference,
        public readonly ?string $description,
        public readonly int $prixAchat,
        public readonly int $prixVente,
        public readonly string $unite,
        public readonly float $seuilAlerte,
        public readonly bool $actif,
        public readonly ?string $dateSuppression,
        public readonly string $dateCreation,
        public readonly string $dateModification,
        public readonly ?string $categorieNom = null,
        public readonly ?string $fournisseurNom = null,
        public readonly float $quantiteDisponible = 0.0,
        public readonly string $etatStock = 'rupture',
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['categorie_id'],
            $row['fournisseur_id'] !== null ? (int) $row['fournisseur_id'] : null,
            (string) $row['nom'],
            (string) $row['reference'],
            $row['description'] !== null ? (string) $row['description'] : null,
            (int) $row['prix_achat'],
            (int) $row['prix_vente'],
            (string) $row['unite'],
            (float) $row['seuil_alerte'],
            (int) $row['actif'] === 1,
            $row['date_suppression'] !== null ? (string) $row['date_suppression'] : null,
            (string) $row['date_creation'],
            (string) $row['date_modification'],
            isset($row['categorie_nom']) ? (string) $row['categorie_nom'] : null,
            isset($row['fournisseur_nom']) ? (string) $row['fournisseur_nom'] : null,
            (float) ($row['quantite_disponible'] ?? 0),
            (string) ($row['etat_stock'] ?? 'rupture'),
        );
    }

    public function estSupprime(): bool
    {
        return $this->dateSuppression !== null;
    }

    public function libelleUnite(): string
    {
        return self::UNITES[$this->unite] ?? ucfirst($this->unite);
    }

    public function stockFaible(): bool
    {
        return $this->etatStock === 'stock_faible';
    }

    public function enRupture(): bool
    {
        return $this->etatStock === 'rupture';
    }

    public function marge(): int
    {
        return $this->prixVente - $this->prixAchat;
    }
}