<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Envoi simulé des messages : chaque message est écrit dans
 * storage/logs/mails.log. Aucun serveur SMTP n'est utilisé.
 * Les liens de mot de passe oublié et de vérification d'adresse passent ici.
 */
final class MailService
{
    public function envoyerMotDePasseOublie(string $email, string $nom, string $jeton): void
    {
        $lien = $this->urlBase() . '/mot-de-passe-oublie/' . $jeton;

        $corps = "Bonjour " . trim($nom) . ",\n\n"
            . "Une demande de réinitialisation de votre mot de passe a été reçue.\n"
            . "Ce lien est valable 60 minutes et ne peut servir qu'une seule fois :\n\n"
            . $lien . "\n\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.\n";

        $this->ecrire($email, 'Réinitialisation de votre mot de passe', $corps);
    }

    public function envoyerVerificationEmail(
        string $email,
        string $nom,
        string $jeton,
        bool $changement = false
    ): void {
        $lien = $this->urlBase() . '/verification-email/' . $jeton;

        $intro = $changement
            ? "Vous avez demandé à remplacer l'adresse e-mail de votre compte SoaBat.\n"
                . "Votre ancienne adresse reste active jusqu'à la confirmation de la nouvelle."
            : "Bienvenue sur SoaBat. Confirmez votre adresse e-mail pour activer toutes les pages de votre compte.";

        $corps = "Bonjour " . trim($nom) . ",\n\n"
            . $intro . "\n\n"
            . "Ce lien est valable 24 heures et ne peut servir qu'une seule fois :\n\n"
            . $lien . "\n\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message : votre adresse ne change pas.\n";

        $this->ecrire(
            $email,
            $changement ? 'Confirmez votre nouvelle adresse e-mail' : 'Vérifiez votre adresse e-mail',
            $corps
        );
    }

    private function ecrire(string $destinataire, string $sujet, string $corps): void
    {
        $repertoire = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs';

        if (!is_dir($repertoire) && !mkdir($repertoire, 0775, true) && !is_dir($repertoire)) {
            error_log('Dossier de journaux de courrier introuvable : ' . $repertoire);

            return;
        }

        $entree = str_repeat('=', 70) . "\n"
            . 'Date    : ' . date('Y-m-d H:i:s') . "\n"
            . 'À       : ' . $destinataire . "\n"
            . 'Sujet   : ' . $sujet . "\n"
            . str_repeat('-', 70) . "\n"
            . $corps . "\n";

        file_put_contents(
            $repertoire . DIRECTORY_SEPARATOR . 'mails.log',
            $entree,
            FILE_APPEND | LOCK_EX
        );
    }

    private function urlBase(): string
    {
        $url = trim((string) ($_ENV['APP_URL'] ?? ''));

        if ($url !== '') {
            return rtrim($url, '/');
        }

        $schema = ($_SERVER['HTTPS'] ?? '') === 'on' ? 'https' : 'http';
        $hote = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';

        return $schema . '://' . $hote;
    }
}
