<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;
use Throwable;

final class VerificationEmailRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array{id: int, nom: string, email: string, actif: int, email_verified_at: ?string}|null
     */
    public function trouverUtilisateur(int $id): ?array
    {
        $requete = $this->pdo->prepare(
            'SELECT id, nom, email, actif, email_verified_at FROM utilisateurs WHERE id = :id LIMIT 1'
        );
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : $ligne;
    }

    public function emailUtiliseParAutre(string $email, int $utilisateurId): bool
    {
        $requete = $this->pdo->prepare(
            'SELECT COUNT(*) FROM utilisateurs WHERE email = :email AND id <> :id'
        );
        $requete->execute(['email' => $email, 'id' => $utilisateurId]);

        return (int) $requete->fetchColumn() > 0;
    }

    public function creer(
        int $utilisateurId,
        string $email,
        string $jetonHash,
        int $dureeMinutes,
        ?string $ip
    ): void {
        $requete = $this->pdo->prepare("
            INSERT INTO verifications_email (
                utilisateur_id, email, jeton_hash, expires_at, ip
            ) VALUES (
                :utilisateur_id, :email, :jeton_hash, datetime('now', :duree), :ip
            )
        ");

        $requete->execute([
            'utilisateur_id' => $utilisateurId,
            'email' => $email,
            'jeton_hash' => $jetonHash,
            'duree' => '+' . $dureeMinutes . ' minutes',
            'ip' => $ip,
        ]);
    }

    /**
     * @return array{id: int, utilisateur_id: int, email: string, email_actuel: string}|null
     */
    public function trouverValide(string $jetonHash): ?array
    {
        $requete = $this->pdo->prepare("
            SELECT v.id, v.utilisateur_id, v.email, u.email AS email_actuel
            FROM verifications_email v
            INNER JOIN utilisateurs u ON u.id = v.utilisateur_id
            WHERE v.jeton_hash = :hash
              AND v.utilise_at IS NULL
              AND v.expires_at > datetime('now')
              AND u.actif = 1
            LIMIT 1
        ");
        $requete->execute(['hash' => $jetonHash]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : $ligne;
    }

    /**
     * Marque le jeton comme utilisé. Si l'adresse demandée diffère de l'adresse
     * actuelle, elle remplace l'ancienne dans la même transaction ; l'ancienne
     * adresse reste donc en place jusqu'à cette confirmation.
     */
    public function consommer(
        int $jetonId,
        int $utilisateurId,
        string $email,
        string $emailActuel
    ): bool {
        $this->pdo->beginTransaction();

        try {
            $marquer = $this->pdo->prepare("
                UPDATE verifications_email
                SET utilise_at = datetime('now')
                WHERE id = :id
                  AND utilise_at IS NULL
                  AND expires_at > datetime('now')
            ");
            $marquer->execute(['id' => $jetonId]);

            if ($marquer->rowCount() !== 1) {
                $this->pdo->rollBack();

                return false;
            }

            if (mb_strtolower($email) !== mb_strtolower($emailActuel)) {
                $occupe = $this->pdo->prepare(
                    'SELECT COUNT(*) FROM utilisateurs WHERE email = :email AND id <> :id'
                );
                $occupe->execute(['email' => $email, 'id' => $utilisateurId]);

                if ((int) $occupe->fetchColumn() > 0) {
                    $this->pdo->rollBack();

                    return false;
                }

                $this->pdo->prepare("
                    UPDATE utilisateurs
                    SET email = :email,
                        email_verified_at = datetime('now'),
                        date_modification = CURRENT_TIMESTAMP
                    WHERE id = :id
                ")->execute(['email' => $email, 'id' => $utilisateurId]);
            } else {
                $this->pdo->prepare("
                    UPDATE utilisateurs
                    SET email_verified_at = datetime('now'),
                        date_modification = CURRENT_TIMESTAMP
                    WHERE id = :id
                ")->execute(['id' => $utilisateurId]);
            }

            // Les autres liens en attente du même compte deviennent inutiles.
            $this->pdo->prepare("
                UPDATE verifications_email
                SET utilise_at = datetime('now')
                WHERE utilisateur_id = :id AND utilise_at IS NULL
            ")->execute(['id' => $utilisateurId]);

            $this->pdo->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function compterParUtilisateurDepuis(int $utilisateurId, int $minutes): int
    {
        $requete = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM verifications_email
            WHERE utilisateur_id = :id
              AND date_creation >= datetime('now', :fenetre)
        ");
        $requete->execute([
            'id' => $utilisateurId,
            'fenetre' => '-' . $minutes . ' minutes',
        ]);

        return (int) $requete->fetchColumn();
    }

    /**
     * Nouvelle adresse en attente de confirmation, s'il y en a une.
     */
    public function enAttente(int $utilisateurId): ?string
    {
        $requete = $this->pdo->prepare("
            SELECT v.email
            FROM verifications_email v
            INNER JOIN utilisateurs u ON u.id = v.utilisateur_id
            WHERE v.utilisateur_id = :id
              AND v.utilise_at IS NULL
              AND v.expires_at > datetime('now')
              AND lower(v.email) <> lower(u.email)
            ORDER BY v.id DESC
            LIMIT 1
        ");
        $requete->execute(['id' => $utilisateurId]);
        $email = $requete->fetchColumn();

        return $email === false ? null : (string) $email;
    }

    public function purger(int $jours = 2): void
    {
        $this->pdo->prepare("
            DELETE FROM verifications_email
            WHERE date_creation < datetime('now', :limite)
        ")->execute(['limite' => '-' . $jours . ' days']);
    }
}
