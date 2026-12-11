<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Flash;
use App\Repositories\VerificationEmailRepository;
use Flight;
final class CompteController extends Controller
{
    public function __construct(private readonly VerificationEmailRepository $verifications)
    {
    }
    public function profil(): void
    {
        $utilisateur = Auth::user();
        $this->render('compte/profil', [
            'title' => 'Mon profil',
            'utilisateur' => $utilisateur,
            'emailEnAttente' => $utilisateur !== null
                ? $this->verifications->enAttente($utilisateur->id)
                : null,
        ]);
    }
    public function modifierProfil(): void
    {
        $u = Auth::user();
        // L'adresse e-mail ne se change pas ici : elle passe par une
        // vérification de la nouvelle adresse (voir /profil/email).
        $q = Database::connection()->prepare('UPDATE utilisateurs SET nom=:nom,telephone=:tel,adresse=:adr,date_modification=CURRENT_TIMESTAMP WHERE id=:id');
        $q->execute(['nom' => trim((string) $this->input('nom', '')), 'tel' => trim((string) $this->input('telephone', '')) ?: null, 'adr' => trim((string) $this->input('adresse', '')) ?: null, 'id' => $u->id]);
        Auth::refresh();
        Flash::success('Profil mis à jour.');
        $this->redirect('/profil');
    }
    public function parametres(): void
    {
        $q = Database::connection()->prepare('SELECT cle,valeur FROM parametres_utilisateur WHERE utilisateur_id=:id');
        $q->execute(['id' => Auth::id()]);
        $p = [];
        foreach ($q as $r)
            $p[$r['cle']] = $r['valeur'];
        $this->render('compte/parametres', ['title' => 'Paramètres', 'parametres' => $p]);
    }
    public function enregistrerParametres(): void
    {
        foreach (['theme', 'notifications'] as $c) {
            $q = Database::connection()->prepare('INSERT INTO parametres_utilisateur(utilisateur_id,cle,valeur) VALUES(:i,:c,:v) ON CONFLICT(utilisateur_id,cle) DO UPDATE SET valeur=excluded.valeur');
            $q->execute(['i' => Auth::id(), 'c' => $c, 'v' => (string) $this->input($c, '')]);
        }
        Flash::success('Paramètres enregistrés.');
        $this->redirect('/parametres');
    }
}
