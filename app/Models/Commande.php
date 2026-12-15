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
        /**
     * Valide les données reçues par l'API.
     *
     * @param array<string, mixed> $data
     * @return array<string, string> erreurs par champ
     */

        // modèle une méthode de validation
        public static function validerApi(array $data, bool $creation = true): array
    {
        $erreurs = [];

        if ($creation) {
            if (
                !isset($data['client_id'])
                || filter_var($data['client_id'], FILTER_VALIDATE_INT) === false
                || (int) $data['client_id'] <= 0
            ) {
                $erreurs['client_id'] = 'entier positif obligatoire';
            }
        }

        if ($creation || array_key_exists('statut', $data)) {
            $statut = $data['statut'] ?? 'brouillon';

            if (!is_string($statut) || !array_key_exists($statut, self::STATUTS)) {
                $erreurs['statut'] = 'valeurs acceptées : ' . implode(', ', array_keys(self::STATUTS));
            }
        }

        $limites = [
            'commentaire' => 500,
            'telephone_contact' => 30,
            'adresse_livraison' => 255,
        ];

        foreach ($limites as $champ => $max) {
            if (
                isset($data[$champ])
                && (!is_string($data[$champ]) || mb_strlen($data[$champ]) > $max)
            ) {
                $erreurs[$champ] = "texte de {$max} caractères maximum";
            }
        }

        if (
            !$creation
            && $erreurs === []
            && array_intersect(array_keys($data), ['statut', 'commentaire', 'telephone_contact', 'adresse_livraison']) === []
        ) {
            $erreurs['general'] = 'aucun champ modifiable fourni';
        }

        return $erreurs;
    }

}