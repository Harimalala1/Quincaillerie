<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;
use App\Models\Fournisseur;
use App\Repositories\FournisseurRepository;

final class FournisseurService
{
    public function __construct(private readonly FournisseurRepository $fournisseurs)
    {
    }

    public function compter(array $filtres): int
    {
        return $this->fournisseurs->compter($filtres);
    }

    /** @return array<int, Fournisseur> */
    public function lister(
        array $filtres,
        string $tri,
        string $direction,
        int $limite,
        int $offset
    ): array {
        return $this->fournisseurs->paginer($filtres, $tri, $direction, $limite, $offset);
    }

    public function trouver(int $id): ?Fournisseur
    {
        return $this->fournisseurs->trouverParId($id);
    }

    /** @return array<int, Fournisseur> */
    public function actifs(): array
    {
        return $this->fournisseurs->actifs();
    }

    /** @return array<int, array<string, mixed>> */
    public function produitsAssocies(int $id): array
    {
        return $this->fournisseurs->produitsAssocies($id);
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public function creer(array $donnees): array
    {
        $donnees = $this->normaliser($donnees);
        $erreurs = $this->valider($donnees);

        if ($this->fournisseurs->nomExiste($donnees['nom'])) {
            $erreurs['nom'] = 'Un fournisseur porte déjà ce nom.';
        }

        if ($erreurs !== []) {
            return $erreurs;
        }

        $id = $this->fournisseurs->creer([
            'nom' => $donnees['nom'],
            'telephone' => $this->ouNull($donnees['telephone']),
            'email' => $this->ouNull($donnees['email']),
            'adresse' => $this->ouNull($donnees['adresse']),
            'description' => $this->ouNull($donnees['description']),
            'actif' => $donnees['actif'],
        ]);

        AuditService::log('FOURNISSEUR_CREATION', 'fournisseur', $id, ['nom' => $donnees['nom']]);

        return [];
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public function modifier(int $id, array $donnees): array
    {
        if ($this->fournisseurs->trouverParId($id) === null) {
            return ['general' => 'Fournisseur introuvable.'];
        }

        $donnees = $this->normaliser($donnees);
        $erreurs = $this->valider($donnees);

        if ($this->fournisseurs->nomExiste($donnees['nom'], $id)) {
            $erreurs['nom'] = 'Un fournisseur porte déjà ce nom.';
        }

        if ($erreurs !== []) {
            return $erreurs;
        }

        $this->fournisseurs->modifier($id, [
            'nom' => $donnees['nom'],
            'telephone' => $this->ouNull($donnees['telephone']),
            'email' => $this->ouNull($donnees['email']),
            'adresse' => $this->ouNull($donnees['adresse']),
            'description' => $this->ouNull($donnees['description']),
            'actif' => $donnees['actif'],
        ]);

        AuditService::log('FOURNISSEUR_MODIFICATION', 'fournisseur', $id, ['nom' => $donnees['nom']]);

        return [];
    }

    public function changerStatut(int $id, bool $actif): ?string
    {
        if ($this->fournisseurs->trouverParId($id) === null) {
            return 'Fournisseur introuvable.';
        }

        $this->fournisseurs->changerStatut($id, $actif);
        AuditService::log(
            $actif ? 'FOURNISSEUR_ACTIVATION' : 'FOURNISSEUR_DESACTIVATION',
            'fournisseur',
            $id
        );

        return null;
    }

    public function supprimer(int $id): ?string
    {
        $fournisseur = $this->fournisseurs->trouverParId($id);

        if ($fournisseur === null) {
            return 'Fournisseur introuvable.';
        }

        if ($this->fournisseurs->compterProduitsActifs($id) > 0) {
            return 'Ce fournisseur est lié à des produits actifs : désactivez-le au lieu de le supprimer.';
        }

        $this->fournisseurs->supprimerLogiquement($id);
        AuditService::log('FOURNISSEUR_SUPPRESSION', 'fournisseur', $id, ['nom' => $fournisseur->nom]);

        return null;
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, mixed>
     */
    private function normaliser(array $donnees): array
    {
        return [
            'nom' => trim((string) ($donnees['nom'] ?? '')),
            'telephone' => trim((string) ($donnees['telephone'] ?? '')),
            'email' => mb_strtolower(trim((string) ($donnees['email'] ?? ''))),
            'adresse' => trim((string) ($donnees['adresse'] ?? '')),
            'description' => trim((string) ($donnees['description'] ?? '')),
            'actif' => isset($donnees['actif']) && (string) $donnees['actif'] === '1' ? 1 : 0,
        ];
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    private function valider(array $donnees): array
    {
        return Validator::make(
            $donnees,
            [
                'nom' => 'required|min:2|max:150',
                'telephone' => 'nullable|max:30',
                'email' => 'nullable|email|max:180',
                'adresse' => 'nullable|max:255',
                'description' => 'nullable|max:1000',
            ],
            [
                'nom' => 'Nom du fournisseur',
                'telephone' => 'Téléphone',
                'email' => 'Adresse e-mail',
                'adresse' => 'Adresse',
                'description' => 'Description',
            ]
        )->errors();
    }

    private function ouNull(string $valeur): ?string
    {
        return $valeur !== '' ? $valeur : null;
    }
}