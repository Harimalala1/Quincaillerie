<?php

declare(strict_types=1);

namespace App\Api\V2;

use App\Api\Reponse;
use App\Core\Auth;
use App\Core\Database;
use App\Models\Commande;
use App\Repositories\CommandeRepository;
use Flight;
use Throwable;

final class CommandeControllerV2
{
    public function __construct(private readonly CommandeRepository $commandes)
    {
    }

    public function lister(): void
    {
        $page = max(1, (int) (Flight::request()->query['page'] ?? 1));
        $limite = min(100, max(1, (int) (Flight::request()->query['limite'] ?? 10)));
        $statut = (string) (Flight::request()->query['statut'] ?? '');

        if ($statut !== '' && !array_key_exists($statut, Commande::STATUTS)) {
            $this->erreurValidation('statut', 'valeur inconnue');
            return;
        }

        $filtres = $statut !== '' ? ['statut' => $statut] : [];
        $total = $this->commandes->compterStaff($filtres);
        $liste = $this->commandes->paginerStaff(
            $filtres,
            'date_creation',
            'DESC',
            $limite,
            ($page - 1) * $limite
        );

        Reponse::ok([
            'data' => CommandePresenterV2::presenterListe($liste),
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => $total,
            ],
        ]);
    }

    public function lire(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->erreur('INTROUVABLE', 'Commande introuvable', 404);
            return;
        }

        $commande = $this->commandes->trouverParId((int) $id);

        if ($commande === null) {
            $this->erreur('INTROUVABLE', 'Commande introuvable', 404);
            return;
        }

        Reponse::ok(['data' => CommandePresenterV2::presenter($commande)]);
    }

    public function creer(): void
    {
        $data = $this->corpsJson();

        if ($data === null) {
            $this->erreur('INVALIDE', 'Corps JSON invalide', 400);
            return;
        }

        $erreurs = Commande::validerApi($data, true);

        if ($erreurs === [] && !$this->commandes->clientExiste((int) $data['client_id'])) {
            $erreurs['client_id'] = 'client inexistant';
        }

        if ($erreurs !== []) {
            $this->erreurValidation(null, $erreurs);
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

            error_log('API v2 creation commande : ' . $exception->getMessage());
            $this->erreur('ERREUR', 'Erreur interne', 500);
            return;
        }

        Flight::response()->header('Location', '/api/v2/commandes/' . $id);
        Reponse::ok(
            ['data' => CommandePresenterV2::presenter($this->commandes->trouverParId($id))],
            201
        );
    }

    public function modifier(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->erreur('INTROUVABLE', 'Commande introuvable', 404);
            return;
        }

        $commande = $this->commandes->trouverParId((int) $id);

        if ($commande === null) {
            $this->erreur('INTROUVABLE', 'Commande introuvable', 404);
            return;
        }

        $data = $this->corpsJson();

        if ($data === null) {
            $this->erreur('INVALIDE', 'Corps JSON invalide', 400);
            return;
        }

        $erreurs = Commande::validerApi($data, false);

        if ($erreurs !== []) {
            $this->erreurValidation(null, $erreurs);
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

            error_log('API v2 modification commande : ' . $exception->getMessage());
            $this->erreur('ERREUR', 'Erreur interne', 500);
            return;
        }

        Reponse::ok(
            ['data' => CommandePresenterV2::presenter($this->commandes->trouverParId((int) $id))]
        );
    }

    public function supprimer(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->erreur('INTROUVABLE', 'Commande introuvable', 404);
            return;
        }

        $commande = $this->commandes->trouverParId((int) $id);

        if ($commande === null) {
            $this->erreur('INTROUVABLE', 'Commande introuvable', 404);
            return;
        }

        if ($commande->nombreLignes > 0) {
            $this->erreur('CONFLIT', 'Commande avec lignes : suppression impossible', 409);
            return;
        }

        $this->commandes->supprimer((int) $id);
        Reponse::sansContenu();
    }

    private function corpsJson(): ?array
    {
        $data = json_decode((string) Flight::request()->getBody(), true);

        return is_array($data) ? $data : null;
    }

    private function erreur(string $code, string $message, int $statut): void
    {
        Reponse::ok([
            'erreur' => [
                'code' => $code,
                'message' => $message,
                'champs' => new \stdClass(),
            ],
        ], $statut);
    }

    private function erreurValidation(?string $champ, string|array $valeur): void
    {
        $champs = $champ !== null ? [$champ => (string) $valeur] : $valeur;
        $premier = (string) array_key_first($champs);

        Reponse::ok([
            'erreur' => [
                'code' => 'VALIDATION',
                'message' => $premier . ' : ' . $champs[$premier],
                'champs' => $champs,
            ],
        ], 400);
    }
}