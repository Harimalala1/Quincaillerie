<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;
use App\Models\Categorie;
use App\Repositories\CategorieRepository;

final class CategorieService
{
    public function __construct(private readonly CategorieRepository $categories)
    {
    }

    public function compter(array $filtres): int
    {
        return $this->categories->compter($filtres);
    }

    /** @return array<int, Categorie> */
    public function lister(
        array $filtres,
        string $tri,
        string $direction,
        int $limite,
        int $offset
    ): array {
        return $this->categories->paginer($filtres, $tri, $direction, $limite, $offset);
    }

    public function trouver(int $id): ?Categorie
    {
        return $this->categories->trouverParId($id);
    }

    /** @return array<int, Categorie> */
    public function actives(): array
    {
        return $this->categories->actives();
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public function creer(array $donnees): array
    {
        $donnees = $this->normaliser($donnees);
        $erreurs = $this->valider($donnees);

        if ($this->categories->nomExiste($donnees['nom'])) {
            $erreurs['nom'] = 'Une catégorie porte déjà ce nom.';
        }

        if ($erreurs !== []) {
            return $erreurs;
        }

        $id = $this->categories->creer([
            'nom' => $donnees['nom'],
            'description' => $donnees['description'] !== '' ? $donnees['description'] : null,
            'actif' => $donnees['actif'],
        ]);

        AuditService::log('CATEGORIE_CREATION', 'categorie', $id, ['nom' => $donnees['nom']]);

        return [];
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public function modifier(int $id, array $donnees): array
    {
        if ($this->categories->trouverParId($id) === null) {
            return ['general' => 'Catégorie introuvable.'];
        }

        $donnees = $this->normaliser($donnees);
        $erreurs = $this->valider($donnees);

        if ($this->categories->nomExiste($donnees['nom'], $id)) {
            $erreurs['nom'] = 'Une catégorie porte déjà ce nom.';
        }

        if ($erreurs !== []) {
            return $erreurs;
        }

        $this->categories->modifier($id, [
            'nom' => $donnees['nom'],
            'description' => $donnees['description'] !== '' ? $donnees['description'] : null,
            'actif' => $donnees['actif'],
        ]);

        AuditService::log('CATEGORIE_MODIFICATION', 'categorie', $id, ['nom' => $donnees['nom']]);

        return [];
    }

    public function changerStatut(int $id, bool $actif): ?string
    {
        if ($this->categories->trouverParId($id) === null) {
            return 'Catégorie introuvable.';
        }

        $this->categories->changerStatut($id, $actif);
        AuditService::log(
            $actif ? 'CATEGORIE_ACTIVATION' : 'CATEGORIE_DESACTIVATION',
            'categorie',
            $id
        );

        return null;
    }

    public function supprimer(int $id): ?string
    {
        $categorie = $this->categories->trouverParId($id);

        if ($categorie === null) {
            return 'Catégorie introuvable.';
        }

        if ($this->categories->compterProduitsActifs($id) > 0) {
            return 'Cette catégorie est utilisée par des produits actifs : désactivez-la au lieu de la supprimer.';
        }

        $this->categories->supprimerLogiquement($id);
        AuditService::log('CATEGORIE_SUPPRESSION', 'categorie', $id, ['nom' => $categorie->nom]);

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
                'nom' => 'required|min:2|max:120',
                'description' => 'nullable|max:500',
            ],
            [
                'nom' => 'Nom de la catégorie',
                'description' => 'Description',
            ]
        )->errors();
    }
}