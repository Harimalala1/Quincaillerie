<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Http;
use App\Core\Paginator;
use App\Services\UtilisateurService;

final class UtilisateurController extends Controller
{
    public function __construct(private readonly UtilisateurService $service)
    {
    }

    public function index(): void
    {
        $filtres = [
            'q' => trim((string) $this->query('q', '')),
            'role' => (string) $this->query('role', ''),
            'actif' => (string) $this->query('actif', ''),
        ];

        $tri = (string) $this->query('tri', 'nom');
        $direction = strtoupper((string) $this->query('direction', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        $total = $this->service->compter($filtres);
        $paginator = Paginator::fromRequest($total, 15);

        $this->render('utilisateurs/index', [
            'title' => 'Utilisateurs',
            'utilisateurs' => $this->service->lister(
                $filtres,
                $tri,
                $direction,
                $paginator->parPage(),
                $paginator->offset()
            ),
            'paginator' => $paginator,
            'filtres' => $filtres,
            'tri' => $tri,
            'direction' => $direction,
        ]);
    }

    public function create(): void
    {
        $this->render('utilisateurs/create', [
            'title' => 'Nouvel utilisateur',
        ]);
    }

    public function store(): void
    {
        $donnees = $this->donneesFormulaire();
        $erreurs = $this->service->creer($donnees);

        if ($erreurs !== []) {
            Flash::errors($erreurs);
            Flash::old($donnees);
            Flash::error('Veuillez corriger les champs signalés.');
            $this->redirect('/utilisateurs/nouveau');

            return;
        }

        Flash::success('Utilisateur créé avec succès.');
        $this->redirect('/utilisateurs');
    }

    public function show(string $id): void
    {
        $utilisateur = $this->service->trouver((int) $id);

        if ($utilisateur === null) {
            Http::abort(404, 'Utilisateur introuvable.');
        }

        $this->render('utilisateurs/show', [
            'title' => 'Fiche utilisateur',
            'utilisateur' => $utilisateur,
        ]);
    }

    public function edit(string $id): void
    {
        $utilisateur = $this->service->trouver((int) $id);

        if ($utilisateur === null) {
            Http::abort(404, 'Utilisateur introuvable.');
        }

        $this->render('utilisateurs/edit', [
            'title' => 'Modifier un utilisateur',
            'utilisateur' => $utilisateur,
        ]);
    }

    public function update(string $id): void
    {
        $donnees = $this->donneesFormulaire();
        $erreurs = $this->service->modifier((int) $id, $donnees);

        if ($erreurs !== []) {
            Flash::errors($erreurs);
            Flash::old($donnees);
            Flash::error('Veuillez corriger les champs signalés.');
            $this->redirect('/utilisateurs/' . (int) $id . '/modifier');

            return;
        }

        Flash::success('Utilisateur modifié avec succès.');
        $this->redirect('/utilisateurs/' . (int) $id);
    }

    public function changePassword(string $id): void
    {
        $erreurs = $this->service->changerMotDePasse(
            (int) $id,
            (string) $this->input('mot_de_passe', ''),
            (string) $this->input('mot_de_passe_confirmation', '')
        );

        if ($erreurs !== []) {
            Flash::errors($erreurs);
            Flash::error('Le mot de passe n\'a pas été modifié.');
        } else {
            Flash::success('Mot de passe modifié avec succès.');
        }

        $this->redirect('/utilisateurs/' . (int) $id);
    }

    public function toggle(string $id): void
    {
        $utilisateur = $this->service->trouver((int) $id);

        if ($utilisateur === null) {
            Http::abort(404, 'Utilisateur introuvable.');
        }

        $erreur = $this->service->changerStatut((int) $id, !$utilisateur->actif);

        if ($erreur !== null) {
            Flash::error($erreur);
        } else {
            Flash::success($utilisateur->actif ? 'Compte désactivé.' : 'Compte activé.');
        }

        $this->redirect('/utilisateurs/' . (int) $id);
    }

    /**
     * @return array<string, mixed>
     */
    private function donneesFormulaire(): array
    {
        return [
            'nom' => (string) $this->input('nom', ''),
            'email' => (string) $this->input('email', ''),
            'telephone' => (string) $this->input('telephone', ''),
            'adresse' => (string) $this->input('adresse', ''),
            'role' => (string) $this->input('role', 'gestionnaire'),
            'actif' => (string) $this->input('actif', '0'),
            'mot_de_passe' => (string) $this->input('mot_de_passe', ''),
            'mot_de_passe_confirmation' => (string) $this->input('mot_de_passe_confirmation', ''),
        ];
    }
}