<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Validator;
use App\Services\VerificationEmailService;

final class VerificationEmailController extends Controller
{
    public function __construct(private readonly VerificationEmailService $service)
    {
    }

    public function show(): void
    {
        $utilisateur = Auth::user();

        if ($utilisateur !== null && $utilisateur->estEmailVerifie()) {
            Flash::success(VerificationEmailService::MESSAGE_ADRESSE_DEJA_VERIFIEE);
            $this->redirect('/');

            return;
        }

        $this->render('auth/verifier_email', [
            'title' => 'Vérification de l\'adresse e-mail',
            'emailEnAttente' => $utilisateur !== null
                ? $this->service->emailEnAttente($utilisateur->id)
                : null,
        ], 'layouts/auth');
    }

    public function renvoyer(): void
    {
        $utilisateurId = Auth::id();

        if ($utilisateurId === null) {
            $this->redirect('/login');

            return;
        }

        $resultat = $this->service->envoyer($utilisateurId, $this->ip());

        if ($resultat['ok']) {
            Flash::success($resultat['message']);
        } else {
            Flash::error($resultat['message']);
        }

        $this->redirect('/verifier-email');
    }

    public function changerAdresse(): void
    {
        $utilisateurId = Auth::id();

        if ($utilisateurId === null) {
            $this->redirect('/login');

            return;
        }

        $email = trim((string) $this->input('email', ''));

        $validator = Validator::make(
            ['email' => $email],
            ['email' => 'required|email|max:180'],
            ['email' => 'Adresse e-mail']
        );

        if ($validator->fails()) {
            Flash::errors($validator->errors());
            Flash::old(['email' => $email]);
            Flash::error('Veuillez corriger les champs signalés.');
            $this->redirect('/profil');

            return;
        }

        $resultat = $this->service->envoyerChangement($utilisateurId, $email, $this->ip());

        if ($resultat['ok']) {
            Flash::success($resultat['message']);
        } else {
            Flash::errors(['email' => $resultat['message']]);
            Flash::error($resultat['message']);
        }

        $this->redirect('/profil');
    }

    public function confirmer(string $jeton): void
    {
        $resultat = $this->service->verifier($jeton);

        if ($resultat['ok'] && $resultat['utilisateur_id'] !== null) {
            Auth::refresh();
        }

        $this->render('auth/verification_email_resultat', [
            'title' => 'Vérification de l\'adresse e-mail',
            'succes' => $resultat['ok'],
            'message' => $resultat['message'],
            'connecte' => Auth::check(),
        ], 'layouts/auth');
    }

    private function ip(): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        return is_string($ip) && $ip !== '' ? $ip : null;
    }
}
