<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Réponses d'erreur HTTP rendues avec le layout de l'application.
 */
final class Http
{
    public static function abort(int $statut, string $message = ''): never
    {
        http_response_code($statut);

        $titres = [
            403 => 'Accès refusé',
            404 => 'Page introuvable',
            419 => 'Session expirée',
            500 => 'Erreur interne',
        ];

        $vue = 'errors/404';

        if (in_array($statut, [403, 404, 419, 500], true)) {
            $vue = 'errors/' . $statut;
        }

        echo View::render($vue, [
            'title' => $titres[$statut] ?? 'Erreur',
            'statut' => $statut,
            'message' => $message,
        ]);

        exit;
    }
}