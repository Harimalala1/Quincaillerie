<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Utilisateur;

final class Auth
{
    private const SESSION_KEY = 'auth_id';

    private static ?Utilisateur $cache = null;
    private static bool $cacheCharge = false;

    /**
     * Vérifie les identifiants et ouvre la session.
     */
    public static function attempt(string $email, string $motDePasse): bool
    {
        $pdo = Database::connection();
        $requete = $pdo->prepare('SELECT * FROM utilisateurs WHERE email = :email LIMIT 1');
        $requete->execute(['email' => trim($email)]);
        $ligne = $requete->fetch();

        if ($ligne === false || (int) $ligne['actif'] !== 1) {
            return false;
        }

        if (!password_verify($motDePasse, (string) $ligne['mot_de_passe'])) {
            return false;
        }

        if (password_needs_rehash((string) $ligne['mot_de_passe'], PASSWORD_DEFAULT)) {
            $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = :hash WHERE id = :id')
                ->execute([
                    'hash' => password_hash($motDePasse, PASSWORD_DEFAULT),
                    'id' => (int) $ligne['id'],
                ]);
        }

        self::login((int) $ligne['id']);

        return true;
    }

    public static function login(int $utilisateurId): void
    {
        Session::regenerate();
        Session::set(self::SESSION_KEY, $utilisateurId);
        self::refresh();
    }

    public static function user(): ?Utilisateur
    {
        if (self::$cacheCharge) {
            return self::$cache;
        }

        self::$cacheCharge = true;
        $id = (int) Session::get(self::SESSION_KEY, 0);

        if ($id <= 0) {
            return self::$cache = null;
        }

        $requete = Database::connection()->prepare(
            'SELECT * FROM utilisateurs WHERE id = :id LIMIT 1'
        );
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();

        if ($ligne === false || (int) $ligne['actif'] !== 1) {
            self::logout();

            return self::$cache = null;
        }

        return self::$cache = Utilisateur::fromRow($ligne);
    }

    public static function id(): ?int
    {
        return self::user()?->id;
    }

    public static function check(): bool
    {
        return self::user() instanceof Utilisateur;
    }

    public static function role(): ?string
    {
        return self::user()?->role;
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'administrateur';
    }

    public static function isStaff(): bool
    {
        return in_array(self::role(), ['administrateur', 'gestionnaire'], true);
    }

    public static function isClient(): bool
    {
        return self::role() === 'client';
    }

    public static function logout(): void
    {
        Session::forget(self::SESSION_KEY);
        Session::forget('panier');
        self::refresh();

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /**
     * Vide le cache après une modification du compte connecté.
     */
    public static function refresh(): void
    {
        self::$cache = null;
        self::$cacheCharge = false;
    }
}