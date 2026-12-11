<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Validator;
use App\Services\ReinitialisationMotDePasseService;

final class MotDePasseOublieController extends Controller
{
    public function __construct(private readonly ReinitialisationMotDePasseService $service)
    {
    }

    public function showDemande(): void
    {
        $this->render('auth/mot_de_passe_oublie', [
            'title' => 'Mot de passe oublié',
        ], 'layouts/auth');
    }

    public function demander(): void
    {
        $email = trim((string) $this->input('email', ''));

        $validator = Validator::make(
            ['email' => $email],
            ['email' => 'required|email|max:180'],
            ['email' => 'Adresse e-mail']
        );

        if ($validator->fails()) {
            Flash::errors($validator->errors());
            Flash::old(['email' => $email]);
            $this->redirect('/mot-de-passe-oublie');

            return;
        }

        $message = $this->service->demander($email, $this->ip());

        Flash::success($message);
        $this->redirect('/mot-de-passe-oublie');
    }

    public function showReinitialisation(string $jeton): void
    {
        $this->render('auth/reinitialiser_mot_de_passe', [
            'title' => 'Nouveau mot de passe',
            'jeton' => $jeton,
        ], 'layouts/auth');
    }

    public function reinitialiser(string $jeton): void
    {
        $motDePasse = (string) $this->input('mot_de_passe', '');
        $confirmation = (string) $this->input('mot_de_passe_confirmation', '');

        $validator = Validator::make(
            [
                'mot_de_passe' => $motDePasse,
                'mot_de_passe_confirmation' => $confirmation,
            ],
            [
                'mot_de_passe' => 'required|min:8|max:100|same:mot_de_passe_confirmation',
                'mot_de_passe_confirmation' => 'required',
            ],
            [
                'mot_de_passe' => 'Mot de passe',
                'mot_de_passe_confirmation' => 'Confirmation',
            ]
        );

        if ($validator->fails()) {
            Flash::errors($validator->errors());
            $this->redirect('/mot-de-passe-oublie/' . rawurlencode($jeton));

            return;
        }

        $resultat = $this->service->reinitialiser($jeton, $motDePasse);

        if (!$resultat['ok']) {
            Flash::error($resultat['message']);
            $this->redirect('/mot-de-passe-oublie');

            return;
        }

        Flash::success($resultat['message']);
        $this->redirect('/login');
    }

    private function ip(): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        return is_string($ip) && $ip !== '' ? $ip : null;
    }
}
