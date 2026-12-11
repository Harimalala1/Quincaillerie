<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\VerificationEmailRepository;

final class VerificationEmailService
{
    public const MESSAGE_LIEN_ENVOYE = 'Un lien de vérification a été envoyé. Vérifiez votre boîte de réception.';

    public const MESSAGE_LIEN_INVALIDE = 'Ce lien de vérification est invalide ou a expiré. Demandez un nouveau lien.';

    public const MESSAGE_ADRESSE_DEJA_VERIFIEE = 'Cette adresse e-mail est déjà vérifiée.';

    public const MESSAGE_ADRESSE_UTILISEE = 'Cette adresse e-mail est déjà utilisée par un autre compte.';

    private const MAX_PAR_COMPTE = 3;
    private const FENETRE_MINUTES = 60;
    /** Un lien de vérification reste valable 24 heures. */
    private const DUREE_JETON_MINUTES = 1440;

    public function __construct(
        private readonly VerificationEmailRepository $verifications,
        private readonly MailService $mail
    ) {
    }

    /**
     * Envoie un lien pour vérifier l'adresse actuelle du compte.
     *
     * @return array{ok: bool, message: string}
     */
    public function envoyer(int $utilisateurId, ?string $ip): array
    {
        $utilisateur = $this->verifications->trouverUtilisateur($utilisateurId);

        if ($utilisateur === null || (int) $utilisateur['actif'] !== 1) {
            return ['ok' => false, 'message' => 'Compte introuvable ou désactivé.'];
        }

        if ($utilisateur['email_verified_at'] !== null) {
            return ['ok' => true, 'message' => self::MESSAGE_ADRESSE_DEJA_VERIFIEE];
        }

        return $this->creerEnvoi($utilisateur, (string) $utilisateur['email'], $ip, false);
    }

    /**
     * Envoie un lien à la nouvelle adresse. L'ancienne adresse reste active
     * dans le compte tant que le lien n'est pas confirmé.
     *
     * @return array{ok: bool, message: string}
     */
    public function envoyerChangement(int $utilisateurId, string $nouvelEmail, ?string $ip): array
    {
        $utilisateur = $this->verifications->trouverUtilisateur($utilisateurId);

        if ($utilisateur === null || (int) $utilisateur['actif'] !== 1) {
            return ['ok' => false, 'message' => 'Compte introuvable ou désactivé.'];
        }

        $email = mb_strtolower(trim($nouvelEmail));

        if ($email === mb_strtolower((string) $utilisateur['email'])) {
            return ['ok' => false, 'message' => 'Cette adresse est déjà celle de votre compte.'];
        }

        if ($this->verifications->emailUtiliseParAutre($email, $utilisateurId)) {
            return ['ok' => false, 'message' => self::MESSAGE_ADRESSE_UTILISEE];
        }

        return $this->creerEnvoi($utilisateur, $email, $ip, true);
    }

    /**
     * @return array{ok: bool, message: string, utilisateur_id: ?int}
     */
    public function verifier(string $jeton): array
    {
        $jeton = trim($jeton);

        if (preg_match('/^[a-f0-9]{64}$/', $jeton) !== 1) {
            return ['ok' => false, 'message' => self::MESSAGE_LIEN_INVALIDE, 'utilisateur_id' => null];
        }

        $ligne = $this->verifications->trouverValide(hash('sha256', $jeton));

        if ($ligne === null) {
            return ['ok' => false, 'message' => self::MESSAGE_LIEN_INVALIDE, 'utilisateur_id' => null];
        }

        $utilisateurId = (int) $ligne['utilisateur_id'];
        $email = (string) $ligne['email'];
        $emailActuel = (string) $ligne['email_actuel'];
        $changement = mb_strtolower($email) !== mb_strtolower($emailActuel);

        if ($changement && $this->verifications->emailUtiliseParAutre($email, $utilisateurId)) {
            return ['ok' => false, 'message' => self::MESSAGE_ADRESSE_UTILISEE, 'utilisateur_id' => null];
        }

        $consomme = $this->verifications->consommer(
            (int) $ligne['id'],
            $utilisateurId,
            $email,
            $emailActuel
        );

        if (!$consomme) {
            return ['ok' => false, 'message' => self::MESSAGE_LIEN_INVALIDE, 'utilisateur_id' => null];
        }

        AuditService::log(
            $changement ? 'EMAIL_CHANGE' : 'EMAIL_VERIFIE',
            'utilisateur',
            $utilisateurId,
            ['email' => $email]
        );

        return [
            'ok' => true,
            'message' => $changement
                ? 'Votre nouvelle adresse e-mail est confirmée. Elle remplace maintenant l\'ancienne.'
                : 'Votre adresse e-mail est vérifiée. Vous pouvez maintenant utiliser toutes les pages.',
            'utilisateur_id' => $utilisateurId,
        ];
    }

    public function emailEnAttente(int $utilisateurId): ?string
    {
        return $this->verifications->enAttente($utilisateurId);
    }

    /**
     * @param array{id: int, nom: string, email: string} $utilisateur
     * @return array{ok: bool, message: string}
     */
    private function creerEnvoi(
        array $utilisateur,
        string $email,
        ?string $ip,
        bool $changement
    ): array {
        $utilisateurId = (int) $utilisateur['id'];

        if ($this->verifications->compterParUtilisateurDepuis($utilisateurId, self::FENETRE_MINUTES)
            >= self::MAX_PAR_COMPTE
        ) {
            AuditService::log(
                $changement ? 'EMAIL_CHANGEMENT_LIMITE' : 'EMAIL_VERIFICATION_LIMITE',
                'utilisateur',
                $utilisateurId
            );

            return [
                'ok' => false,
                'message' => 'Trop de demandes de vérification. Réessayez dans une heure.',
            ];
        }

        $jeton = bin2hex(random_bytes(32));

        $this->verifications->purger();
        $this->verifications->creer(
            $utilisateurId,
            $email,
            hash('sha256', $jeton),
            self::DUREE_JETON_MINUTES,
            $ip
        );

        $this->mail->envoyerVerificationEmail(
            $email,
            (string) $utilisateur['nom'],
            $jeton,
            $changement
        );

        AuditService::log(
            $changement ? 'EMAIL_CHANGEMENT_DEMANDE' : 'EMAIL_VERIFICATION_DEMANDE',
            'utilisateur',
            $utilisateurId,
            ['email' => $email]
        );

        return [
            'ok' => true,
            'message' => $changement
                ? 'Un lien de confirmation a été envoyé à la nouvelle adresse. L\'ancienne adresse reste active jusqu\'à la confirmation.'
                : self::MESSAGE_LIEN_ENVOYE,
        ];
    }
}
