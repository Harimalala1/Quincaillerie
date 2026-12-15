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

        private function corpsJson(): ?array
    {
        $data = json_decode((string) Flight::request()->getBody(), true);

        return is_array($data) ? $data : null;
    }

    private function premiereErreur(array $erreurs): string
    {
        $champ = (string) array_key_first($erreurs);

        return $champ . ' : ' . $erreurs[$champ];
    }

    public function creer(): void
    {
        $data = $this->corpsJson();

        if ($data === null) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = Commande::validerApi($data, true);

        if ($erreurs === [] && !$this->commandes->clientExiste((int) $data['client_id'])) {
            $erreurs['client_id'] = 'client inexistant';
        }

        if ($erreurs !== []) {
            Reponse::erreur($this->premiereErreur($erreurs), 400);
            return;
        }

        $statut = (string) ($data['statut'] ?? 'brouillon');
        $pdo = Database::connection();

        try {
            $pdo->beginTransaction();

            $id = $this->commandes->creer([
                'client_id' => (int) $data['client_id'],
                'reference' => $this->commandes->referenceSuivante(),
                'statut' => $statut,
                'commentaire' => isset($data['commentaire']) ? (string) $data['commentaire'] : null,
                'telephone_contact' => isset($data['telephone_contact']) ? (string) $data['telephone_contact'] : null,
                'adresse_livraison' => isset($data['adresse_livraison']) ? (string) $data['adresse_livraison'] : null,
            ]);

            $this->commandes->enregistrerHistoriqueStatut($id, null, $statut, Auth::id());

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('API creation commande : ' . $exception->getMessage());
            Reponse::erreur('Erreur interne', 500);
            return;
        }

        Flight::response()->header('Location', '/api/v1/commandes/' . $id);
        Reponse::ok(CommandePresenterV1::presenter($this->commandes->trouverParId($id)), 201);
    }

    public function modifier(string $id): void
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

        $data = $this->corpsJson();

        if ($data === null) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = Commande::validerApi($data, false);

        if ($erreurs !== []) {
            Reponse::erreur($this->premiereErreur($erreurs), 400);
            return;
        }

        $statut = array_key_exists('statut', $data) ? (string) $data['statut'] : $commande->statut;
        $commentaire = array_key_exists('commentaire', $data)
            ? ($data['commentaire'] !== null ? (string) $data['commentaire'] : null)
            : $commande->commentaire;
        $telephone = array_key_exists('telephone_contact', $data)
            ? ($data['telephone_contact'] !== null ? (string) $data['telephone_contact'] : null)
            : $commande->telephoneContact;
        $adresse = array_key_exists('adresse_livraison', $data)
            ? ($data['adresse_livraison'] !== null ? (string) $data['adresse_livraison'] : null)
            : $commande->adresseLivraison;

        $pdo = Database::connection();

        try {
            $pdo->beginTransaction();
            $this->commandes->modifier((int) $id, [
                'statut' => $statut,
                'commentaire' => $commentaire,
                'telephone_contact' => $telephone,
                'adresse_livraison' => $adresse,
            ]);

            if ($statut !== $commande->statut) {
                $this->commandes->enregistrerHistoriqueStatut(
                    (int) $id,
                    $commande->statut,
                    $statut,
                    Auth::id()
                );
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('API modification commande : ' . $exception->getMessage());
            Reponse::erreur('Erreur interne', 500);
            return;
        }

        Reponse::ok(CommandePresenterV1::presenter($this->commandes->trouverParId((int) $id)));
    }

    public function supprimer(string $id): void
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

        if ($commande->nombreLignes > 0) {
            Reponse::erreur('Commande avec lignes : suppression impossible', 409);
            return;
        }

        $this->commandes->supprimer((int) $id);
        Reponse::sansContenu();
    }

}