<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Validator;
use App\Services\AuthService;

final class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function showLogin(): void
    {
        $this->render('auth/login', [
            'title' => 'Connexion',
        ], 'layouts/auth');
    }

    public function login(): void
    {
        $email = trim((string) $this->input('email', ''));
        $motDePasse = (string) $this->input('mot_de_passe', '');

        $validator = Validator::make(
            ['email' => $email, 'mot_de_passe' => $motDePasse],
            [
                'email' => 'required|email|max:180',
                'mot_de_passe' => 'required|min:8|max:100',
            ],
            [
                'email' => 'Adresse e-mail',
                'mot_de_passe' => 'Mot de passe',
            ]
        );

        if ($validator->fails()) {
            Flash::errors($validator->errors());
            Flash::old(['email' => $email]);
            Flash::error('Veuillez corriger les champs signalés.');
            $this->redirect('/login');

            return;
        }

        $resultat = $this->auth->connecter($email, $motDePasse);

        if (!$resultat['ok']) {
            Flash::old(['email' => $email]);
            Flash::error($resultat['message'] ?? 'Connexion impossible.');
            $this->redirect('/login');

            return;
        }

        $utilisateur = auth_user();
        Flash::success('Bienvenue' . ($utilisateur !== null ? ', ' . $utilisateur->nom : '') . ' !');
        $this->redirect('/');
    }

    public function logout(): void
    {
        $this->auth->deconnecter();
        Flash::success('Vous êtes maintenant déconnecté.');
        $this->redirect('/login');
    }
}