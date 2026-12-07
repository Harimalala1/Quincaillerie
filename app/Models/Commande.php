<?php

declare(strict_types=1);

namespace App\Models;

final class Commande
{
    public const STATUTS = [
        'brouillon' => 'Brouillon',
        'en_attente' => 'En attente',
        'confirmee' => 'Confirmée',
        'livree' => 'Livrée',
        'annulee' => 'Annulée',
    ];

    public function __construct(
        public readonly int $id,
        public readonly int $clientId,
        public readonly string $reference,
        public readonly string $statut,
        public readonly ?string $commentaire,
        public readonly ?string $telephoneContact,
        public readonly ?string $adresseLivraison,
        public readonly ?int $traiteePar,
        public readonly ?string $dateTraitement,
        public readonly string $dateCreation,
        public readonly string $dateModification,
        public readonly int $montantTotal = 0,
        public readonly ?string $clientNom = null,
        public readonly ?string $traiteeParNom = null,
        public readonly int $nombreLignes = 0,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['client_id'],
            (string) $row['reference'],
            (string) $row['statut'],
            $row['commentaire'] !== null ? (string) $row['commentaire'] : null,
            $row['telephone_contact'] !== null ? (string) $row['telephone_contact'] : null,
            $row['adresse_livraison'] !== null ? (string) $row['adresse_livraison'] : null,
            $row['traitee_par'] !== null ? (int) $row['traitee_par'] : null,
            $row['date_traitement'] !== null ? (string) $row['date_traitement'] : null,
            (string) $row['date_creation'],
            (string) $row['date_modification'],
            (int) ($row['montant_total'] ?? 0),
            isset($row['client_nom']) ? (string) $row['client_nom'] : null,
            isset($row['traitee_par_nom']) ? (string) $row['traitee_par_nom'] : null,
            (int) ($row['nombre_lignes'] ?? 0),
        );
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? ucfirst($this->statut);
    }

    public function peutEtreAnnuleeParClient(): bool
    {
        return in_array($this->statut, ['brouillon', 'en_attente'], true);
    }

    public function estLivree(): bool
    {
        return $this->statut === 'livree';
    }

    public function estAnnulee(): bool
    {
        return $this->statut === 'annulee';
    }
}