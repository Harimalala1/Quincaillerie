<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Session;

final class AuthService
{
    private const MAX_TENTATIVES = 5;
    private const FENETRE_SECONDES = 900; // 15 minutes

    /**
     * @return array{ok: bool, message: ?string}
     */
    public function connecter(string $email, string $motDePasse): array
    {
        if ($this->tropDeTentatives()) {
            return [
                'ok' => false,
                'message' => 'Trop de tentatives de connexion. Réessayez dans quelques minutes.',
            ];
        }

        if (!Auth::attempt($email, $motDePasse)) {
            $this->enregistrerEchec();

            return [
                'ok' => false,
                'message' => 'Adresse e-mail ou mot de passe incorrect.',
            ];
        }

        $this->reinitialiserTentatives();

        $utilisateur = Auth::user();
        AuditService::log('CONNEXION', 'utilisateur', $utilisateur?->id);

        return ['ok' => true, 'message' => null];
    }

    public function deconnecter(): void
    {
        $id = Auth::id();

        if ($id !== null) {
            AuditService::log('DECONNEXION', 'utilisateur', $id);
        }

        Auth::logout();
    }

    private function tropDeTentatives(): bool
    {
        $tentatives = $this->tentativesRecentes();

        return count($tentatives) >= self::MAX_TENTATIVES;
    }

    private function enregistrerEchec(): void
    {
        $tentatives = $this->tentativesRecentes();
        $tentatives[] = time();

        Session::set('auth_tentatives', $tentatives);
    }

    private function reinitialiserTentatives(): void
    {
        Session::forget('auth_tentatives');
    }

    /**
     * @return array<int, int>
     */
    private function tentativesRecentes(): array
    {
        $tentatives = Session::get('auth_tentatives', []);

        if (!is_array($tentatives)) {
            return [];
        }

        $limite = time() - self::FENETRE_SECONDES;

        return array_values(array_filter(
            $tentatives,
            static fn ($horodatage): bool => is_int($horodatage) && $horodatage >= $limite
        ));
    }
}