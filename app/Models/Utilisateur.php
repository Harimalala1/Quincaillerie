<?php

declare(strict_types=1);

namespace App\Models;

final class Utilisateur
{
    public function __construct(
        public readonly int $id,
        public readonly string $nom,
        public readonly string $email,
        public readonly ?string $telephone,
        public readonly ?string $adresse,
        public readonly string $role,
        public readonly bool $actif,
        public readonly string $dateCreation,
        public readonly string $dateModification,
        public readonly ?string $emailVerifieLe = null,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['nom'],
            (string) $row['email'],
            $row['telephone'] !== null ? (string) $row['telephone'] : null,
            $row['adresse'] !== null ? (string) $row['adresse'] : null,
            (string) $row['role'],
            (int) $row['actif'] === 1,
            (string) $row['date_creation'],
            (string) $row['date_modification'],
            isset($row['email_verified_at']) ? (string) $row['email_verified_at'] : null,
        );
    }

    public function estEmailVerifie(): bool
    {
        return $this->emailVerifieLe !== null;
    }

    public function estAdmin(): bool
    {
        return $this->role === 'administrateur';
    }

    public function estGestionnaire(): bool
    {
        return $this->role === 'gestionnaire';
    }

    public function estClient(): bool
    {
        return $this->role === 'client';
    }

    public function estStaff(): bool
    {
        return $this->estAdmin() || $this->estGestionnaire();
    }

    public function libelleRole(): string
    {
        return match ($this->role) {
            'administrateur' => 'Administrateur',
            'gestionnaire' => 'Gestionnaire',
            'client' => 'Client',
            default => ucfirst($this->role),
        };
    }

    public function initiales(): string
    {
        $mots = preg_split('/\s+/', trim($this->nom)) ?: [];
        $initiales = '';

        foreach (array_slice($mots, 0, 2) as $mot) {
            $initiales .= mb_strtoupper(mb_substr($mot, 0, 1));
        }

        return $initiales !== '' ? $initiales : '?';
    }
}