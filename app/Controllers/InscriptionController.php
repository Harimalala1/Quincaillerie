<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Services\UtilisateurService;
use App\Services\VerificationEmailService;

final class InscriptionController extends Controller
{
    public function __construct(
        private readonly UtilisateurService $utilisateurs,
        private readonly VerificationEmailService $verifications
    ) {
    }

    public function show(): void
    {
        $this->render('auth/inscription', [
            'title' => 'Créer un compte',
        ], 'layouts/auth');
    }

    public function store(): void
    {
        $donnees = [
            'nom' => trim((string) $this->input('nom', '')),
            'email' => mb_strtolower(trim((string) $this->input('email', ''))),
            'telephone' => trim((string) $this->input('telephone', '')),
            'adresse' => '',
            'role' => 'client',
            'actif' => '1',
            'mot_de_passe' => (string) $this->input('mot_de_passe', ''),
            'mot_de_passe_confirmation' => (string) $this->input('mot_de_passe_confirmation', ''),
        ];

        // L'adresse n'est pas encore vérifiée : le lien est envoyé après création.
        $erreurs = $this->utilisateurs->creer($donnees, false);

        if ($erreurs !== []) {
            Flash::errors($erreurs);
            Flash::old([
                'nom' => $donnees['nom'],
                'email' => $donnees['email'],
                'telephone' => $donnees['telephone'],
            ]);
            Flash::error('Veuillez corriger les champs signalés.');
            $this->redirect('/inscription');

            return;
        }

        $utilisateur = $this->utilisateurs->trouverParEmail($donnees['email']);

        if ($utilisateur === null) {
            Flash::error('Le compte n\'a pas pu être créé.');
            $this->redirect('/inscription');

            return;
        }

        Auth::login($utilisateur->id);
        $resultat = $this->verifications->envoyer($utilisateur->id, $this->ip());

        Flash::success('Votre compte est créé. ' . $resultat['message']);
        $this->redirect('/verifier-email');
    }

    private function ip(): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        return is_string($ip) && $ip !== '' ? $ip : null;
    }
}
