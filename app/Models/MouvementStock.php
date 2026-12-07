<?php

declare(strict_types=1);

namespace App\Models;

final class MouvementStock
{
    public const TYPES = [
        'initialisation' => 'Initialisation',
        'entree' => 'Entrée',
        'sortie' => 'Sortie',
    ];

    public function __construct(
        public readonly int $id,
        public readonly int $produitId,
        public readonly int $utilisateurId,
        public readonly ?int $commandeId,
        public readonly string $typeMouvement,
        public readonly float $quantite,
        public readonly ?int $coutUnitaire,
        public readonly string $motif,
        public readonly ?string $referenceDocument,
        public readonly string $dateMouvement,
        public readonly string $dateCreation,
        public readonly ?string $produitNom = null,
        public readonly ?string $produitReference = null,
        public readonly ?string $unite = null,
        public readonly ?string $categorieNom = null,
        public readonly ?string $fournisseurNom = null,
        public readonly ?string $utilisateurNom = null,
        public readonly ?string $commandeReference = null,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['produit_id'],
            (int) $row['utilisateur_id'],
            $row['commande_id'] !== null ? (int) $row['commande_id'] : null,
            (string) $row['type_mouvement'],
            (float) $row['quantite'],
            $row['cout_unitaire'] !== null ? (int) $row['cout_unitaire'] : null,
            (string) $row['motif'],
            $row['reference_document'] !== null ? (string) $row['reference_document'] : null,
            (string) $row['date_mouvement'],
            (string) $row['date_creation'],
            isset($row['produit_nom']) ? (string) $row['produit_nom'] : null,
            isset($row['produit_reference']) ? (string) $row['produit_reference'] : null,
            isset($row['unite']) ? (string) $row['unite'] : null,
            isset($row['categorie_nom']) ? (string) $row['categorie_nom'] : null,
            isset($row['fournisseur_nom']) ? (string) $row['fournisseur_nom'] : null,
            isset($row['utilisateur_nom']) ? (string) $row['utilisateur_nom'] : null,
            isset($row['commande_reference']) ? (string) $row['commande_reference'] : null,
        );
    }

    public function estEntree(): bool
    {
        return in_array($this->typeMouvement, ['initialisation', 'entree'], true);
    }

    public function estSortie(): bool
    {
        return $this->typeMouvement === 'sortie';
    }

    public function signe(): string
    {
        return $this->estSortie() ? '−' : '+';
    }

    public function libelleType(): string
    {
        return self::TYPES[$this->typeMouvement] ?? ucfirst($this->typeMouvement);
    }

    public function valeurTotale(): int
    {
        return (int) round($this->quantite * (float) ($this->coutUnitaire ?? 0));
    }
}