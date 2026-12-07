<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Flash;
final class CorbeilleController extends Controller
{
    public function index(): void
    {
        $pdo = Database::connection();
        $items = [];
        foreach (['produits', 'categories', 'fournisseurs'] as $table) {
            $q = $pdo->query("SELECT id, nom, date_suppression FROM {$table} WHERE date_suppression IS NOT NULL ORDER BY date_suppression DESC");
            foreach ($q as $r)
                $items[] = ['table' => $table, 'id' => $r['id'], 'nom' => $r['nom'], 'date' => $r['date_suppression']];
        }
        $this->render('corbeille/index', ['title' => 'Corbeille', 'items' => $items]);
    }
    public function restaurer(): void
    {
        $table = (string) $this->input('table', '');
        $id = (int) $this->input('id', 0);
        if (in_array($table, ['produits', 'categories', 'fournisseurs'], true) && $id > 0) {
            $q = Database::connection()->prepare("UPDATE {$table} SET date_suppression=NULL, actif=1, date_modification=CURRENT_TIMESTAMP WHERE id=:id");
            $q->execute(['id' => $id]);
            Flash::success('Élément restauré.');
        }
        $this->redirect('/corbeille');
    }
}
