<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;
use App\Models\Produit;
use App\Repositories\ProduitRepository;

final class ProduitService
{
    public function __construct(private readonly ProduitRepository $produits)
    {
    }

    public function compter(array $filtres): int
    {
        return $this->produits->compter($filtres);
    }

    /** @return array<int, Produit> */
    public function lister(
        array $filtres,
        string $tri,
        string $direction,
        int $limite,
        int $offset
    ): array {
        return $this->produits->paginer($filtres, $tri, $direction, $limite, $offset);
    }

    public function trouver(int $id): ?Produit
    {
        return $this->produits->trouverParId($id);
    }

    /** @return array<int, Produit> */
    public function actifs(): array
    {
        return $this->produits->actifs();
    }

    /** @return array<int, Produit> */
    public function enAlerte(int $limite = 10): array
    {
        return $this->produits->enAlerte($limite);
    }

    /** @return array<int, array{id: int, nom: string}> */
    public function categoriesFiltre(): array
    {
        return $this->produits->categoriesFiltre();
    }

    /** @return array<int, array{id: int, nom: string}> */
    public function fournisseursFiltre(): array
    {
        return $this->produits->fournisseursFiltre();
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public function creer(array $donnees): array
    {
        $donnees = $this->normaliser($donnees);
        $erreurs = $this->valider($donnees);

        if ($this->produits->referenceExiste($donnees['reference'])) {
            $erreurs['reference'] = 'Cette référence produit est déjà utilisée.';
        }

        if (!$this->produits->categorieActiveExiste($donnees['categorie_id'])) {
            $erreurs['categorie_id'] = 'La catégorie choisie est introuvable ou inactive.';
        }

        if ($donnees['fournisseur_id'] !== null
            && !$this->produits->fournisseurActifExiste($donnees['fournisseur_id'])
        ) {
            $erreurs['fournisseur_id'] = 'Le fournisseur choisi est introuvable ou inactif.';
        }

        if ($erreurs !== []) {
            return $erreurs;
        }

        $id = $this->produits->creer([
            'categorie_id' => $donnees['categorie_id'],
            'fournisseur_id' => $donnees['fournisseur_id'],
            'nom' => $donnees['nom'],
            'reference' => $donnees['reference'],
            'description' => $donnees['description'] !== '' ? $donnees['description'] : null,
            'prix_achat' => $donnees['prix_achat'],
            'prix_vente' => $donnees['prix_vente'],
            'unite' => $donnees['unite'],
            'seuil_alerte' => $donnees['seuil_alerte'],
            'actif' => $donnees['actif'],
        ]);

        AuditService::log('PRODUIT_CREATION', 'produit', $id, [
            'reference' => $donnees['reference'],
            'nom' => $donnees['nom'],
        ]);

        return [];
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public function modifier(int $id, array $donnees): array
    {
        if ($this->produits->trouverParId($id) === null) {
            return ['general' => 'Produit introuvable.'];
        }

        $donnees = $this->normaliser($donnees);
        $erreurs = $this->valider($donnees);

        if ($this->produits->referenceExiste($donnees['reference'], $id)) {
            $erreurs['reference'] = 'Cette référence produit est déjà utilisée.';
        }

        if (!$this->produits->categorieActiveExiste($donnees['categorie_id'])) {
            $erreurs['categorie_id'] = 'La catégorie choisie est introuvable ou inactive.';
        }

        if ($donnees['fournisseur_id'] !== null
            && !$this->produits->fournisseurActifExiste($donnees['fournisseur_id'])
        ) {
            $erreurs['fournisseur_id'] = 'Le fournisseur choisi est introuvable ou inactif.';
        }

        if ($erreurs !== []) {
            return $erreurs;
        }

        $this->produits->modifier($id, [
            'categorie_id' => $donnees['categorie_id'],
            'fournisseur_id' => $donnees['fournisseur_id'],
            'nom' => $donnees['nom'],
            'reference' => $donnees['reference'],
            'description' => $donnees['description'] !== '' ? $donnees['description'] : null,
            'prix_achat' => $donnees['prix_achat'],
            'prix_vente' => $donnees['prix_vente'],
            'unite' => $donnees['unite'],
            'seuil_alerte' => $donnees['seuil_alerte'],
            'actif' => $donnees['actif'],
        ]);

        AuditService::log('PRODUIT_MODIFICATION', 'produit', $id, [
            'reference' => $donnees['reference'],
        ]);

        return [];
    }

    public function changerStatut(int $id, bool $actif): ?string
    {
        if ($this->produits->trouverParId($id) === null) {
            return 'Produit introuvable.';
        }

        $this->produits->changerStatut($id, $actif);
        AuditService::log(
            $actif ? 'PRODUIT_ACTIVATION' : 'PRODUIT_DESACTIVATION',
            'produit',
            $id
        );

        return null;
    }

    public function supprimer(int $id): ?string
    {
        $produit = $this->produits->trouverParId($id);

        if ($produit === null) {
            return 'Produit introuvable.';
        }

        $this->produits->supprimerLogiquement($id);
        AuditService::log('PRODUIT_SUPPRESSION', 'produit', $id, [
            'reference' => $produit->reference,
        ]);

        return null;
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, mixed>
     */
    private function normaliser(array $donnees): array
    {
        $fournisseur = trim((string) ($donnees['fournisseur_id'] ?? ''));

        return [
            'categorie_id' => (int) ($donnees['categorie_id'] ?? 0),
            'fournisseur_id' => $fournisseur !== '' ? (int) $fournisseur : null,
            'nom' => trim((string) ($donnees['nom'] ?? '')),
            'reference' => strtoupper(trim((string) ($donnees['reference'] ?? ''))),
            'description' => trim((string) ($donnees['description'] ?? '')),
            'prix_achat' => (string) ($donnees['prix_achat'] ?? '0'),
            'prix_vente' => (string) ($donnees['prix_vente'] ?? '0'),
            'unite' => (string) ($donnees['unite'] ?? 'piece'),
            'seuil_alerte' => (string) ($donnees['seuil_alerte'] ?? '0'),
            'actif' => isset($donnees['actif']) && (string) $donnees['actif'] === '1' ? 1 : 0,
        ];
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    private function valider(array $donnees): array
    {
        $erreurs = Validator::make(
            $donnees,
            [
                'categorie_id' => 'required|integer|min_value:1',
                'nom' => 'required|min:2|max:150',
                'reference' => 'required|min:2|max:60',
                'description' => 'nullable|max:1000',
                'prix_achat' => 'required|integer|min_value:0',
                'prix_vente' => 'required|integer|min_value:0',
                'unite' => 'required|in:piece,sac,kg,litre,metre,rouleau,boite,pot,carton',
                'seuil_alerte' => 'required|numeric|min_value:0',
            ],
            [
                'categorie_id' => 'Catégorie',
                'nom' => 'Nom du produit',
                'reference' => 'Référence',
                'description' => 'Description',
                'prix_achat' => 'Prix d\'achat',
                'prix_vente' => 'Prix de vente',
                'unite' => 'Unité',
                'seuil_alerte' => 'Seuil d\'alerte',
            ]
        )->errors();

        if (!isset($erreurs['prix_vente'])
            && is_numeric($donnees['prix_vente'])
            && is_numeric($donnees['prix_achat'])
            && (float) $donnees['prix_vente'] < (float) $donnees['prix_achat']
        ) {
            $erreurs['prix_vente'] = 'Le prix de vente ne peut pas être inférieur au prix d\'achat.';
        }

        return $erreurs;
    }
}