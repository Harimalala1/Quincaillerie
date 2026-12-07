<?php

declare(strict_types=1);

namespace App\Models;

final class Fournisseur
{
    public function __construct(
        public readonly int $id,
        public readonly string $nom,
        public readonly ?string $telephone,
        public readonly ?string $email,
        public readonly ?string $adresse,
        public readonly ?string $description,
        public readonly bool $actif,
        public readonly ?string $dateSuppression,
        public readonly string $dateCreation,
        public readonly string $dateModification,
        public readonly int $nombreProduits = 0,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['nom'],
            $row['telephone'] !== null ? (string) $row['telephone'] : null,
            $row['email'] !== null ? (string) $row['email'] : null,
            $row['adresse'] !== null ? (string) $row['adresse'] : null,
            $row['description'] !== null ? (string) $row['description'] : null,
            (int) $row['actif'] === 1,
            $row['date_suppression'] !== null ? (string) $row['date_suppression'] : null,
            (string) $row['date_creation'],
            (string) $row['date_modification'],
            (int) ($row['nombre_produits'] ?? 0),
        );
    }

    public function estSupprime(): bool
    {
        return $this->dateSuppression !== null;
    }
}