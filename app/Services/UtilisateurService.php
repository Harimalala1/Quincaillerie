<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Validator;
use App\Models\Utilisateur;
use App\Repositories\UtilisateurRepository;

final class UtilisateurService
{
    public function __construct(private readonly UtilisateurRepository $utilisateurs)
    {
    }

    public function compter(array $filtres): int
    {
        return $this->utilisateurs->compter($filtres);
    }

    /**
     * @return array<int, Utilisateur>
     */
    public function lister(
        array $filtres,
        string $tri,
        string $direction,
        int $limite,
        int $offset
    ): array {
        return $this->utilisateurs->paginer($filtres, $tri, $direction, $limite, $offset);
    }

    public function trouver(int $id): ?Utilisateur
    {
        return $this->utilisateurs->trouverParId($id);
    }

    public function trouverParEmail(string $email): ?Utilisateur
    {
        return $this->utilisateurs->trouverParEmail($email);
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string> erreurs (vide si succès)
     */
    public function creer(array $donnees, bool $emailVerifie = true): array
    {
        $donnees = $this->normaliser($donnees);

        $validator = Validator::make(
            $donnees,
            [
                'nom' => 'required|min:2|max:120',
                'email' => 'required|email|max:180',
                'telephone' => 'nullable|max:30',
                'adresse' => 'nullable|max:255',
                'role' => 'required|in:administrateur,gestionnaire,client',
                'mot_de_passe' => 'required|min:8|max:100',
                'mot_de_passe_confirmation' => 'required|same:mot_de_passe',
            ],
            $this->labels()
        );

        $erreurs = $validator->errors();

        if ($this->utilisateurs->emailExiste($donnees['email'])) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($erreurs !== []) {
            return $erreurs;
        }

        $id = $this->utilisateurs->creer([
            'nom' => $donnees['nom'],
            'email' => $donnees['email'],
            'mot_de_passe' => password_hash($donnees['mot_de_passe'], PASSWORD_DEFAULT),
            'telephone' => $donnees['telephone'] !== '' ? $donnees['telephone'] : null,
            'adresse' => $donnees['adresse'] !== '' ? $donnees['adresse'] : null,
            'role' => $donnees['role'],
            'actif' => isset($donnees['actif']) && (string) $donnees['actif'] === '1' ? 1 : 0,
        ]);

        // Un compte créé par un administrateur est considéré comme vérifié.
        // L'inscription publique passe emailVerifie = false et envoie un lien.
        if ($emailVerifie) {
            $this->utilisateurs->marquerEmailVerifie($id);
        }

        AuditService::log('UTILISATEUR_CREATION', 'utilisateur', $id, [
            'email' => $donnees['email'],
            'role' => $donnees['role'],
        ]);

        return [];
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public function modifier(int $id, array $donnees): array
    {
        $utilisateur = $this->utilisateurs->trouverParId($id);

        if ($utilisateur === null) {
            return ['general' => 'Utilisateur introuvable.'];
        }

        $donnees = $this->normaliser($donnees);

        $validator = Validator::make(
            $donnees,
            [
                'nom' => 'required|min:2|max:120',
                'email' => 'required|email|max:180',
                'telephone' => 'nullable|max:30',
                'adresse' => 'nullable|max:255',
                'role' => 'required|in:administrateur,gestionnaire,client',
            ],
            $this->labels()
        );

        $erreurs = $validator->errors();

        if ($this->utilisateurs->emailExiste($donnees['email'], $id)) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        $actifDemande = isset($donnees['actif']) && (string) $donnees['actif'] === '1';

        if ($id === Auth::id()) {
            if ($donnees['role'] !== $utilisateur->role) {
                $erreurs['role'] = 'Vous ne pouvez pas modifier votre propre rôle.';
            }

            if (!$actifDemande) {
                $erreurs['actif'] = 'Vous ne pouvez pas désactiver votre propre compte.';
            }
        }

        $etaitAdminActif = $utilisateur->role === 'administrateur' && $utilisateur->actif;
        $resteAdminActif = $donnees['role'] === 'administrateur' && $actifDemande;

        if ($etaitAdminActif && !$resteAdminActif
            && $this->utilisateurs->compterAdminActifs($id) === 0
        ) {
            $erreurs['role'] = 'Impossible de retirer le dernier administrateur actif.';
        }

        if ($erreurs !== []) {
            return $erreurs;
        }

        $emailChange = mb_strtolower((string) $utilisateur->email) !== $donnees['email'];

        $this->utilisateurs->modifier($id, [
            'nom' => $donnees['nom'],
            'email' => $donnees['email'],
            'telephone' => $donnees['telephone'] !== '' ? $donnees['telephone'] : null,
            'adresse' => $donnees['adresse'] !== '' ? $donnees['adresse'] : null,
            'role' => $donnees['role'],
            'actif' => $actifDemande ? 1 : 0,
        ]);

        // Une adresse modifiée par un administrateur doit être vérifiée
        // par son titulaire avant de retrouver l'accès complet.
        if ($emailChange) {
            $this->utilisateurs->reinitialiserVerification($id);
        }

        AuditService::log('UTILISATEUR_MODIFICATION', 'utilisateur', $id, [
            'email' => $donnees['email'],
            'role' => $donnees['role'],
            'actif' => $actifDemande,
        ]);

        return [];
    }

    /**
     * @return array<string, string>
     */
    public function changerMotDePasse(int $id, string $motDePasse, string $confirmation): array
    {
        if ($this->utilisateurs->trouverParId($id) === null) {
            return ['general' => 'Utilisateur introuvable.'];
        }

        $validator = Validator::make(
            [
                'mot_de_passe' => $motDePasse,
                'mot_de_passe_confirmation' => $confirmation,
            ],
            [
                'mot_de_passe' => 'required|min:8|max:100',
                'mot_de_passe_confirmation' => 'required|same:mot_de_passe',
            ],
            $this->labels()
        );

        if ($validator->fails()) {
            return $validator->errors();
        }

        $this->utilisateurs->modifierMotDePasse(
            $id,
            password_hash($motDePasse, PASSWORD_DEFAULT)
        );

        AuditService::log('UTILISATEUR_MOT_DE_PASSE', 'utilisateur', $id);

        return [];
    }

    /**
     * @return string|null message d'erreur, null si succès
     */
    public function changerStatut(int $id, bool $actif): ?string
    {
        $utilisateur = $this->utilisateurs->trouverParId($id);

        if ($utilisateur === null) {
            return 'Utilisateur introuvable.';
        }

        if ($id === Auth::id() && !$actif) {
            return 'Vous ne pouvez pas désactiver votre propre compte.';
        }

        if (!$actif && $utilisateur->role === 'administrateur' && $utilisateur->actif
            && $this->utilisateurs->compterAdminActifs($id) === 0
        ) {
            return 'Impossible de désactiver le dernier administrateur actif.';
        }

        $this->utilisateurs->changerStatut($id, $actif);
        AuditService::log(
            $actif ? 'UTILISATEUR_ACTIVATION' : 'UTILISATEUR_DESACTIVATION',
            'utilisateur',
            $id
        );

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
            'email' => mb_strtolower(trim((string) ($donnees['email'] ?? ''))),
            'telephone' => trim((string) ($donnees['telephone'] ?? '')),
            'adresse' => trim((string) ($donnees['adresse'] ?? '')),
            'role' => (string) ($donnees['role'] ?? 'gestionnaire'),
            'actif' => isset($donnees['actif']) ? (string) $donnees['actif'] : '0',
            'mot_de_passe' => (string) ($donnees['mot_de_passe'] ?? ''),
            'mot_de_passe_confirmation' => (string) ($donnees['mot_de_passe_confirmation'] ?? ''),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function labels(): array
    {
        return [
            'nom' => 'Nom complet',
            'email' => 'Adresse e-mail',
            'telephone' => 'Téléphone',
            'adresse' => 'Adresse',
            'role' => 'Rôle',
            'actif' => 'Statut',
            'mot_de_passe' => 'Mot de passe',
            'mot_de_passe_confirmation' => 'Confirmation du mot de passe',
        ];
    }
}