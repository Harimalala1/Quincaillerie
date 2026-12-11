<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Services\CorbeilleService;

final class CorbeilleController extends Controller
{
    public function __construct(private readonly CorbeilleService $service)
    {
    }

    public function index(): void
    {
        $this->render('corbeille/index', [
            'title' => 'Corbeille',
            'items' => $this->service->lister(),
        ]);
    }

    public function restaurer(): void
    {
        $erreur = $this->service->restaurer($this->table(), $this->id());

        if ($erreur === null) {
            Flash::success('Élément restauré.');
        } else {
            Flash::error($erreur);
        }

        $this->redirect('/corbeille');
    }

    public function supprimerDefinitivement(): void
    {
        $erreur = $this->service->supprimerDefinitivement($this->table(), $this->id());

        if ($erreur === null) {
            Flash::success('Élément supprimé définitivement.');
        } else {
            Flash::error($erreur);
        }

        $this->redirect('/corbeille');
    }

    private function table(): string
    {
        return (string) $this->input('table', '');
    }

    private function id(): int
    {
        return (int) $this->input('id', 0);
    }
}
