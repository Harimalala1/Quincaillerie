<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;
use Throwable;

final class ReinitialisationMotDePasseRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array{id: int, nom: string, email: string, actif: int}|null
     */
    public function trouverUtilisateurParEmail(string $email): ?array
    {
        $requete = $this->pdo->prepare(
            'SELECT id, nom, email, actif FROM utilisateurs WHERE email = :email LIMIT 1'
        );
        $requete->execute(['email' => $email]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : $ligne;
    }

    public function creer(
        int $utilisateurId,
        string $jetonHash,
        int $dureeMinutes,
        ?string $ip
    ): void {
        $requete = $this->pdo->prepare("
            INSERT INTO reinitialisations_mot_de_passe (
                utilisateur_id, jeton_hash, expires_at, ip
            ) VALUES (
                :utilisateur_id, :jeton_hash, datetime('now', :duree), :ip
            )
        ");

        $requete->execute([
            'utilisateur_id' => $utilisateurId,
            'jeton_hash' => $jetonHash,
            'duree' => '+' . $dureeMinutes . ' minutes',
            'ip' => $ip,
        ]);
    }

    /**
     * @return array{id: int, utilisateur_id: int}|null
     */
    public function trouverValide(string $jetonHash): ?array
    {
        $requete = $this->pdo->prepare("
            SELECT j.id, j.utilisateur_id
            FROM reinitialisations_mot_de_passe j
            INNER JOIN utilisateurs u ON u.id = j.utilisateur_id
            WHERE j.jeton_hash = :hash
              AND j.utilise_at IS NULL
              AND j.expires_at > datetime('now')
              AND u.actif = 1
            LIMIT 1
        ");
        $requete->execute(['hash' => $jetonHash]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : $ligne;
    }

    /**
     * Marque le jeton comme utilisé et change le mot de passe dans la même
     * transaction. Un jeton ne peut donc servir qu'une seule fois.
     */
    public function consommerJeton(int $jetonId, int $utilisateurId, string $hashMotDePasse): bool
    {
        $this->pdo->beginTransaction();

        try {
            $marquer = $this->pdo->prepare("
                UPDATE reinitialisations_mot_de_passe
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

            $this->pdo->prepare('UPDATE utilisateurs SET mot_de_passe = :hash WHERE id = :id')
                ->execute(['hash' => $hashMotDePasse, 'id' => $utilisateurId]);

            // Les autres liens en attente du même compte deviennent inutiles.
            $this->pdo->prepare("
                UPDATE reinitialisations_mot_de_passe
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
            FROM reinitialisations_mot_de_passe
            WHERE utilisateur_id = :id
              AND date_creation >= datetime('now', :fenetre)
        ");
        $requete->execute([
            'id' => $utilisateurId,
            'fenetre' => '-' . $minutes . ' minutes',
        ]);

        return (int) $requete->fetchColumn();
    }

    public function compterParIpDepuis(string $ip, int $minutes): int
    {
        $requete = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM reinitialisations_mot_de_passe
            WHERE ip = :ip
              AND date_creation >= datetime('now', :fenetre)
        ");
        $requete->execute([
            'ip' => $ip,
            'fenetre' => '-' . $minutes . ' minutes',
        ]);

        return (int) $requete->fetchColumn();
    }

    public function purger(int $jours = 2): void
    {
        $this->pdo->prepare("
            DELETE FROM reinitialisations_mot_de_passe
            WHERE date_creation < datetime('now', :limite)
        ")->execute(['limite' => '-' . $jours . ' days']);
    }
}
