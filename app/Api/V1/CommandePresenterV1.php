<?php

declare(strict_types=1);

namespace App\Api\V1;

use App\Models\Commande;

final class CommandePresenterV1
{
    /**
     * @return array<string, mixed>
     */
    public static function presenter(Commande $commande): array
    {
        return [
            'id' => $commande->id,
            'reference' => $commande->reference,
            'client_id' => $commande->clientId,
            'client' => $commande->clientNom,
            'statut' => $commande->statut,
            'montant' => $commande->montantTotal,
            'date_cmd' => substr($commande->dateCreation, 0, 10),
            'commentaire' => $commande->commentaire,
        ];
    }

    /**
     * @param array<int, Commande> $commandes
     * @return array<int, array<string, mixed>>
     */
    public static function presenterListe(array $commandes): array
    {
        return array_map([self::class, 'presenter'], $commandes);
    }
}