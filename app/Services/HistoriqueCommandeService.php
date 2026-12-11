<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\HistoriqueCommandeRepository;

final class HistoriqueCommandeService
{
    private const STATUTS = [
        'brouillon',
        'en_attente',
        'confirmee',
        'annulee',
        'livree',
    ];

    public function __construct(
        private readonly HistoriqueCommandeRepository $repository
    ) {
    }

    /**
     * Prépare et sécurise les filtres.
     */
    public function preparerFiltres(array $filtres): array
    {
        $reference = trim((string) ($filtres['reference'] ?? ''));

        $ancienStatut = (string) ($filtres['ancien_statut'] ?? '');
        $nouveauStatut = (string) ($filtres['nouveau_statut'] ?? '');

        $utilisateurId = filter_var(
            $filtres['utilisateur_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($utilisateurId === false || $utilisateurId <= 0) {
            $utilisateurId = null;
        }

        $dateDebut = $this->validerDate($filtres['date_debut'] ?? '');
        $dateFin = $this->validerDate($filtres['date_fin'] ?? '');

        if (
            $dateDebut !== null &&
            $dateFin !== null &&
            $dateDebut > $dateFin
        ) {
            $dateDebut = null;
            $dateFin = null;
        }

        return [
            'reference' => $reference,
            'ancien_statut' => in_array($ancienStatut, self::STATUTS, true)
                ? $ancienStatut
                : '',
            'nouveau_statut' => in_array($nouveauStatut, self::STATUTS, true)
                ? $nouveauStatut
                : '',
            'utilisateur_id' => $utilisateurId,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
        ];
    }

    /**
     * Vérifie qu'une date est au format YYYY-MM-DD.
     */
    private function validerDate(mixed $date): ?string
    {
        if (!is_string($date) || $date === '') {
            return null;
        }

        $objetDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (
            $objetDate === false ||
            $objetDate->format('Y-m-d') !== $date
        ) {
            return null;
        }

        return $date;
    }

    public function compter(array $filtres): int
    {
        return $this->repository->compter($filtres);
    }

    public function lister(
        array $filtres,
        int $limite,
        int $offset
    ): array {
        return $this->repository->lister($filtres, $limite, $offset);
    }

    public function listerUtilisateurs(): array
    {
        return $this->repository->listerUtilisateurs();
    }
}
