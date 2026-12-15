<?php

declare(strict_types=1);

namespace App\Api;

use Flight;

final class Reponse
{
    public static function ok(mixed $data, int $code = 200): void
    {
        Flight::response()->header('Content-Type', 'application/json; charset=utf-8');
        Flight::json($data, $code);
    }

    public static function sansContenu(): void
    {
        Flight::response()->status(204);
        Flight::response()->clearBody();
    }

    public static function erreur(string $message, int $code): void
    {
        self::ok(['erreur' => $message], $code);
    }

    /**
     * Envoie une erreur JSON et arrete la requete (pour les middlewares).
     */
    public static function erreurEtArret(string $message, int $code): void
    {
        Flight::jsonHalt(['erreur' => $message], $code);
    }
}