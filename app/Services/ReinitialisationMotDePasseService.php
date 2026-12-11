<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ReinitialisationMotDePasseRepository;

final class ReinitialisationMotDePasseService
{
    /** Message unique, que le compte existe ou non. */
    public const MESSAGE_GENERIQUE = 'Si un compte correspond à cette adresse, un lien de réinitialisation vient d\'être envoyé. Vérifiez votre boîte de réception.';

    public const MESSAGE_JETON_INVALIDE = 'Ce lien de réinitialisation est invalide ou a expiré. Demandez un nouveau lien.';

    private const MAX_PAR_COMPTE = 3;
    private const MAX_PAR_IP = 5;
    private const FENETRE_MINUTES = 60;
    private const DUREE_JETON_MINUTES = 60;

    public function __construct(
        private readonly ReinitialisationMotDePasseRepository $jetons,
        private readonly MailService $mail
    ) {
    }

    /**
     * Enregistre une demande et envoie le lien. Renvoie toujours le même
     * message, même si l'adresse est inconnue ou si la limite est atteinte.
     */
    public function demander(string $email, ?string $ip): string
    {
        $email = mb_strtolower(trim($email));
        $utilisateur = $this->jetons->trouverUtilisateurParEmail($email);

        if ($utilisateur === null || (int) $utilisateur['actif'] !== 1) {
            return self::MESSAGE_GENERIQUE;
        }

        $utilisateurId = (int) $utilisateur['id'];

        if ($this->limiteAtteinte($utilisateurId, $ip)) {
            AuditService::log('MOT_DE_PASSE_DEMANDE_LIMITE', 'utilisateur', $utilisateurId);

            return self::MESSAGE_GENERIQUE;
        }

        $jeton = bin2hex(random_bytes(32));

        $this->jetons->purger();
        $this->jetons->creer(
            $utilisateurId,
            hash('sha256', $jeton),
            self::DUREE_JETON_MINUTES,
            $ip
        );

        $this->mail->envoyerMotDePasseOublie(
            (string) $utilisateur['email'],
            (string) $utilisateur['nom'],
            $jeton
        );

        AuditService::log('MOT_DE_PASSE_DEMANDE', 'utilisateur', $utilisateurId);

        return self::MESSAGE_GENERIQUE;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function reinitialiser(string $jeton, string $motDePasse): array
    {
        $jeton = trim($jeton);

        if (preg_match('/^[a-f0-9]{64}$/', $jeton) !== 1) {
            return ['ok' => false, 'message' => self::MESSAGE_JETON_INVALIDE];
        }

        $ligne = $this->jetons->trouverValide(hash('sha256', $jeton));

        if ($ligne === null) {
            return ['ok' => false, 'message' => self::MESSAGE_JETON_INVALIDE];
        }

        $consomme = $this->jetons->consommerJeton(
            (int) $ligne['id'],
            (int) $ligne['utilisateur_id'],
            password_hash($motDePasse, PASSWORD_DEFAULT)
        );

        if (!$consomme) {
            return ['ok' => false, 'message' => self::MESSAGE_JETON_INVALIDE];
        }

        AuditService::log('MOT_DE_PASSE_REINITIALISE', 'utilisateur', (int) $ligne['utilisateur_id']);

        return [
            'ok' => true,
            'message' => 'Votre mot de passe a été modifié. Vous pouvez maintenant vous connecter.',
        ];
    }

    private function limiteAtteinte(int $utilisateurId, ?string $ip): bool
    {
        if ($this->jetons->compterParUtilisateurDepuis($utilisateurId, self::FENETRE_MINUTES)
            >= self::MAX_PAR_COMPTE
        ) {
            return true;
        }

        return $ip !== null
            && $ip !== ''
            && $this->jetons->compterParIpDepuis($ip, self::FENETRE_MINUTES) >= self::MAX_PAR_IP;
    }
}
