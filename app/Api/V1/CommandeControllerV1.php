<?php

declare(strict_types=1);

namespace App\Api\V1;

use App\Api\Reponse;
use App\Repositories\CommandeRepository;

final class CommandeControllerV1
{
    public function __construct(private readonly CommandeRepository $commandes)
    {
    }

    public function lister(): void
    {
        $liste = $this->commandes->listerTout();
        Reponse::ok(CommandePresenterV1::presenterListe($liste));
    }

    public function lire(string $id): void
    {
        if (!ctype_digit($id)) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $commande = $this->commandes->trouverParId((int) $id);

        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok(CommandePresenterV1::presenter($commande));
    }
}