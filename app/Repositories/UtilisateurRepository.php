<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Utilisateur;
use PDO;

final class UtilisateurRepository
{
    /** Colonnes autorisées pour le tri (liste blanche). */
    public const COLONNES_TRI = [
        'nom' => 'nom',
        'email' => 'email',
        'telephone' => 'telephone',
        'role' => 'role',
        'actif' => 'actif',
        'date_creation' => 'date_creation',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array{q?: string, role?: string, actif?: string} $filtres
     * @return array<int, Utilisateur>
     */
    public function paginer(
        array $filtres,
        string $tri,
        string $direction,
        int $limite,
        int $offset
    ): array {
        [$where, $params] = $this->construireWhere($filtres);

        $colonne = self::COLONNES_TRI[$tri] ?? self::COLONNES_TRI['nom'];
        $sens = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $requete = $this->pdo->prepare("
            SELECT *
            FROM utilisateurs
            {$where}
            ORDER BY {$colonne} {$sens}, id ASC
            LIMIT :limite OFFSET :offset
        ");

        foreach ($params as $cle => $valeur) {
            $requete->bindValue(':' . $cle, $valeur);
        }

        $requete->bindValue(':limite', $limite, PDO::PARAM_INT);
        $requete->bindValue(':offset', $offset, PDO::PARAM_INT);
        $requete->execute();

        return array_map(
            static fn (array $ligne): Utilisateur => Utilisateur::fromRow($ligne),
            $requete->fetchAll()
        );
    }

    /**
     * @param array{q?: string, role?: string, actif?: string} $filtres
     */
    public function compter(array $filtres): int
    {
        [$where, $params] = $this->construireWhere($filtres);

        $requete = $this->pdo->prepare("SELECT COUNT(*) FROM utilisateurs {$where}");
        $requete->execute($params);

        return (int) $requete->fetchColumn();
    }

    public function trouverParId(int $id): ?Utilisateur
    {
        $requete = $this->pdo->prepare('SELECT * FROM utilisateurs WHERE id = :id LIMIT 1');
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : Utilisateur::fromRow($ligne);
    }

    public function trouverParEmail(string $email): ?Utilisateur
    {
        $requete = $this->pdo->prepare('SELECT * FROM utilisateurs WHERE email = :email LIMIT 1');
        $requete->execute(['email' => trim($email)]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : Utilisateur::fromRow($ligne);
    }

    public function marquerEmailVerifie(int $id): void
    {
        $this->pdo->prepare("UPDATE utilisateurs SET email_verified_at = datetime('now') WHERE id = :id")
            ->execute(['id' => $id]);
    }

    public function reinitialiserVerification(int $id): void
    {
        $this->pdo->prepare('UPDATE utilisateurs SET email_verified_at = NULL WHERE id = :id')
            ->execute(['id' => $id]);
    }

    public function emailExiste(string $email, ?int $exclureId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM utilisateurs WHERE email = :email';
        $params = ['email' => trim($email)];

        if ($exclureId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exclureId;
        }

        $requete = $this->pdo->prepare($sql);
        $requete->execute($params);

        return (int) $requete->fetchColumn() > 0;
    }

    /**
     * @param array{nom: string, email: string, mot_de_passe: string, telephone: ?string, adresse: ?string, role: string, actif: int} $donnees
     */
    public function creer(array $donnees): int
    {
        $requete = $this->pdo->prepare("
            INSERT INTO utilisateurs (
                nom, email, mot_de_passe, telephone, adresse, role, actif
            ) VALUES (
                :nom, :email, :mot_de_passe, :telephone, :adresse, :role, :actif
            )
        ");

        $requete->execute([
            'nom' => $donnees['nom'],
            'email' => $donnees['email'],
            'mot_de_passe' => $donnees['mot_de_passe'],
            'telephone' => $donnees['telephone'],
            'adresse' => $donnees['adresse'],
            'role' => $donnees['role'],
            'actif' => $donnees['actif'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array{nom: string, email: string, telephone: ?string, adresse: ?string, role: string, actif: int} $donnees
     */
    public function modifier(int $id, array $donnees): void
    {
        $requete = $this->pdo->prepare("
            UPDATE utilisateurs
            SET nom = :nom,
                email = :email,
                telephone = :telephone,
                adresse = :adresse,
                role = :role,
                actif = :actif
            WHERE id = :id
        ");

        $requete->execute([
            'nom' => $donnees['nom'],
            'email' => $donnees['email'],
            'telephone' => $donnees['telephone'],
            'adresse' => $donnees['adresse'],
            'role' => $donnees['role'],
            'actif' => $donnees['actif'],
            'id' => $id,
        ]);
    }

    public function modifierMotDePasse(int $id, string $hash): void
    {
        $this->pdo->prepare('UPDATE utilisateurs SET mot_de_passe = :hash WHERE id = :id')
            ->execute(['hash' => $hash, 'id' => $id]);
    }

    public function changerStatut(int $id, bool $actif): void
    {
        $this->pdo->prepare('UPDATE utilisateurs SET actif = :actif WHERE id = :id')
            ->execute(['actif' => $actif ? 1 : 0, 'id' => $id]);
    }

    public function compterAdminActifs(?int $exclureId = null): int
    {
        $sql = "SELECT COUNT(*) FROM utilisateurs
                WHERE role = 'administrateur' AND actif = 1";
        $params = [];

        if ($exclureId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exclureId;
        }

        $requete = $this->pdo->prepare($sql);
        $requete->execute($params);

        return (int) $requete->fetchColumn();
    }

    /**
     * @return array<int, Utilisateur>
     */
    public function tous(): array
    {
        $requete = $this->pdo->query('SELECT * FROM utilisateurs ORDER BY nom ASC');

        return array_map(
            static fn (array $ligne): Utilisateur => Utilisateur::fromRow($ligne),
            $requete->fetchAll()
        );
    }

    /**
     * @param array{q?: string, role?: string, actif?: string} $filtres
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function construireWhere(array $filtres): array
    {
        $conditions = [];
        $params = [];

        $recherche = trim((string) ($filtres['q'] ?? ''));

        if ($recherche !== '') {
            $conditions[] = '(nom LIKE :q1 OR email LIKE :q2 OR telephone LIKE :q3)';
            $motif = '%' . $recherche . '%';
            $params['q1'] = $motif;
            $params['q2'] = $motif;
            $params['q3'] = $motif;
        }

        $role = (string) ($filtres['role'] ?? '');

        if (in_array($role, ['administrateur', 'gestionnaire', 'client'], true)) {
            $conditions[] = 'role = :role';
            $params['role'] = $role;
        }

        $actif = (string) ($filtres['actif'] ?? '');

        if ($actif === '1' || $actif === '0') {
            $conditions[] = 'actif = :actif';
            $params['actif'] = (int) $actif;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return [$where, $params];
    }
}