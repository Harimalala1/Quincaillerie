<?php

declare(strict_types=1);

namespace App\Api\V2;

use App\Models\Commande;

final class CommandePresenterV2
{
    /**
     * @return array<string, mixed>
     */
    public static function presenter(Commande $commande): array
    {
        return [
            'id' => $commande->id,
            'reference' => $commande->reference,
            'client' => $commande->clientNom,
            'statut' => $commande->statut,
            'montant' => [
                'valeur' => $commande->montantTotal,
                'devise' => 'MGA',
            ],
            'date_commande' => substr($commande->dateCreation, 0, 10),
            'commentaire' => $commande->commentaire,
            'telephone_contact' => $commande->telephoneContact,
            'adresse_livraison' => $commande->adresseLivraison,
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