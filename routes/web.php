<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\MotDePasseOublieController;
use App\Repositories\ReinitialisationMotDePasseRepository;
use App\Services\MailService;
use App\Services\ReinitialisationMotDePasseService;
use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;
use App\Services\AuthService;

use App\Controllers\InscriptionController;
use App\Controllers\VerificationEmailController;
use App\Repositories\VerificationEmailRepository;
use App\Services\VerificationEmailService;

use App\Controllers\UtilisateurController;
use App\Middleware\AdminMiddleware;
use App\Repositories\UtilisateurRepository;
use App\Services\UtilisateurService;

use App\Controllers\CategorieController;
use App\Middleware\StaffMiddleware;
use App\Repositories\CategorieRepository;
use App\Services\CategorieService;

use App\Controllers\FournisseurController;
use App\Repositories\FournisseurRepository;
use App\Services\FournisseurService;

use App\Controllers\ProduitController;
use App\Services\ProduitService;

use App\Controllers\MouvementStockController;
use App\Repositories\MouvementStockRepository;
use App\Repositories\ProduitRepository;
use App\Services\MouvementStockService;

use App\Controllers\CommandeController;
use App\Middleware\ClientMiddleware;
use App\Repositories\CommandeRepository;
use App\Services\CommandeService;
use App\Controllers\AuditController;
use App\Repositories\AuditRepository;
use App\Services\AuditJournalService;
use App\Controllers\CompteController;
use App\Controllers\CorbeilleController;
use App\Repositories\CorbeilleRepository;
use App\Services\CorbeilleService;

use App\Controllers\HistoriqueCommandeController;
use App\Repositories\HistoriqueCommandeRepository;
use App\Services\HistoriqueCommandeService;


$auth = new AuthController(new AuthService());
$pdo = Database::connection();
$audit = new AuditController(new AuditJournalService(new AuditRepository($pdo)));
$compte = new CompteController(new VerificationEmailRepository($pdo));
$corbeille = new CorbeilleController(
    new CorbeilleService(new CorbeilleRepository($pdo))
);

\Flight::route('GET /login', [$auth, 'showLogin'])->addMiddleware(GuestMiddleware::class);
\Flight::route('POST /login', [$auth, 'login'])->addMiddleware(GuestMiddleware::class);
\Flight::route('POST /logout', [$auth, 'logout'])->addMiddleware(AuthMiddleware::class);

// Mot de passe oublié : accessible sans connexion.
$motDePasseOublie = new MotDePasseOublieController(
    new ReinitialisationMotDePasseService(
        new ReinitialisationMotDePasseRepository($pdo),
        new MailService()
    )
);

\Flight::route('GET /mot-de-passe-oublie', [$motDePasseOublie, 'showDemande'])->addMiddleware(GuestMiddleware::class);
\Flight::route('POST /mot-de-passe-oublie', [$motDePasseOublie, 'demander'])->addMiddleware(GuestMiddleware::class);
\Flight::route('GET /mot-de-passe-oublie/@jeton', [$motDePasseOublie, 'showReinitialisation'])->addMiddleware(GuestMiddleware::class);
\Flight::route('POST /mot-de-passe-oublie/@jeton', [$motDePasseOublie, 'reinitialiser'])->addMiddleware(GuestMiddleware::class);

// Vérification de l'adresse e-mail : inscription, renvoi et confirmation.
$verificationsEmail = new VerificationEmailService(
    new VerificationEmailRepository($pdo),
    new MailService()
);
$verificationEmail = new VerificationEmailController($verificationsEmail);
$inscription = new InscriptionController(
    new UtilisateurService(new UtilisateurRepository($pdo)),
    $verificationsEmail
);

\Flight::route('GET /inscription', [$inscription, 'show'])->addMiddleware(GuestMiddleware::class);
\Flight::route('POST /inscription', [$inscription, 'store'])->addMiddleware(GuestMiddleware::class);
\Flight::route('GET /verification-email/@jeton', [$verificationEmail, 'confirmer']);
\Flight::route('GET /verifier-email', [$verificationEmail, 'show'])->addMiddleware(AuthMiddleware::class);
\Flight::route('POST /verifier-email/renvoyer', [$verificationEmail, 'renvoyer'])->addMiddleware(AuthMiddleware::class);
\Flight::route('POST /profil/email', [$verificationEmail, 'changerAdresse'])->addMiddleware(AuthMiddleware::class);
\Flight::route('GET /journal', [$audit, 'index'])->addMiddleware(AdminMiddleware::class);
\Flight::route('GET /profil', [$compte, 'profil'])->addMiddleware(AuthMiddleware::class);
\Flight::route('GET /parametres', [$compte, 'parametres'])->addMiddleware(AuthMiddleware::class);
\Flight::route('GET /corbeille', [$corbeille, 'index'])->addMiddleware(AdminMiddleware::class);
\Flight::route('POST /corbeille/restaurer', [$corbeille, 'restaurer'])->addMiddleware(AdminMiddleware::class);
\Flight::route('POST /corbeille/supprimer', [$corbeille, 'supprimerDefinitivement'])->addMiddleware(AdminMiddleware::class);
\Flight::route('POST /parametres', [$compte, 'enregistrerParametres'])->addMiddleware(AuthMiddleware::class);


$utilisateurs = new UtilisateurController(
    new UtilisateurService(new UtilisateurRepository($pdo))
);

Router::register($pdo);

\Flight::group('/utilisateurs', function () use ($utilisateurs): void {
    \Flight::route('GET /', [$utilisateurs, 'index']);
    \Flight::route('GET /nouveau', [$utilisateurs, 'create']);
    \Flight::route('POST /', [$utilisateurs, 'store']);
    \Flight::route('GET /@id', [$utilisateurs, 'show']);
    \Flight::route('GET /@id/modifier', [$utilisateurs, 'edit']);
    \Flight::route('POST /@id', [$utilisateurs, 'update']);
    \Flight::route('POST /@id/mot-de-passe', [$utilisateurs, 'changePassword']);
    \Flight::route('POST /@id/statut', [$utilisateurs, 'toggle']);
}, [AdminMiddleware::class]);


$categories = new CategorieController(
    new CategorieService(new CategorieRepository($pdo))
);

\Flight::group('/categories', function () use ($categories): void {
    \Flight::route('GET /', [$categories, 'index']);
    \Flight::route('GET /nouvelle', [$categories, 'create']);
    \Flight::route('POST /', [$categories, 'store']);
    \Flight::route('GET /@id/modifier', [$categories, 'edit']);
    \Flight::route('POST /@id', [$categories, 'update']);
    \Flight::route('POST /@id/statut', [$categories, 'toggle']);
    \Flight::route('POST /@id/supprimer', [$categories, 'destroy']);
}, [StaffMiddleware::class]);


$produits = new ProduitController(
    new ProduitService(new ProduitRepository($pdo)),
    new CategorieService(new CategorieRepository($pdo)),
    new FournisseurService(new FournisseurRepository($pdo))
);

// Lecture : tous les utilisateurs connectés (le client ne voit que l'actif).
\Flight::route('GET /produits', [$produits, 'index'])->addMiddleware(AuthMiddleware::class);
\Flight::route('GET /produits/nouveau', [$produits, 'create'])->addMiddleware(StaffMiddleware::class);
\Flight::route('GET /produits/@id', [$produits, 'show'])->addMiddleware(AuthMiddleware::class);

// Écriture : staff uniquement.
\Flight::group('/produits', function () use ($produits): void {
    \Flight::route('POST /', [$produits, 'store']);
    \Flight::route('GET /@id/modifier', [$produits, 'edit']);
    \Flight::route('POST /@id', [$produits, 'update']);
    \Flight::route('POST /@id/statut', [$produits, 'toggle']);
    \Flight::route('POST /@id/supprimer', [$produits, 'destroy']);
});


$fournisseurs = new FournisseurController(
    new FournisseurService(new FournisseurRepository($pdo))
);

\Flight::group('/fournisseurs', function () use ($fournisseurs): void {
    \Flight::route('GET /', [$fournisseurs, 'index']);
    \Flight::route('GET /nouveau', [$fournisseurs, 'create']);
    \Flight::route('POST /', [$fournisseurs, 'store']);
    \Flight::route('GET /@id', [$fournisseurs, 'show']);
    \Flight::route('GET /@id/modifier', [$fournisseurs, 'edit']);
    \Flight::route('POST /@id', [$fournisseurs, 'update']);
    \Flight::route('POST /@id/statut', [$fournisseurs, 'toggle']);
    \Flight::route('POST /@id/supprimer', [$fournisseurs, 'destroy']);
}, [StaffMiddleware::class]);


$mouvements = new MouvementStockController(
    new MouvementStockService(
        new MouvementStockRepository($pdo),
        new ProduitRepository($pdo)
    )
);

\Flight::group('/mouvements', function () use ($mouvements): void {
    \Flight::route('GET /', [$mouvements, 'index']);
    \Flight::route('GET /entree', [$mouvements, 'entreeForm']);
    \Flight::route('POST /entree', [$mouvements, 'entreeStore']);
    \Flight::route('GET /sortie', [$mouvements, 'sortieForm']);
    \Flight::route('POST /sortie', [$mouvements, 'sortieStore']);
    \Flight::route('GET /initialisation', [$mouvements, 'initialisationForm']);
    \Flight::route('POST /initialisation', [$mouvements, 'initialisationStore']);
    \Flight::route('GET /@id', [$mouvements, 'show']);
}, [StaffMiddleware::class]);


$commandes = new CommandeController(
    new CommandeService(
        new CommandeRepository($pdo),
        new ProduitRepository($pdo),
        new MouvementStockRepository($pdo)
    ),
    new ProduitService(new ProduitRepository($pdo))
);

\Flight::group('/commandes', function () use ($commandes): void {
    \Flight::route('GET /', [$commandes, 'index']);

    \Flight::route('GET /panier', [$commandes, 'panier']);
    \Flight::route('POST /panier/ajouter', [$commandes, 'ajouter']);
    \Flight::route('POST /panier/modifier', [$commandes, 'modifier']);
    \Flight::route('POST /panier/retirer', [$commandes, 'retirer']);
    \Flight::route('POST /panier/vider', [$commandes, 'vider']);
    \Flight::route('POST /panier/valider', [$commandes, 'valider']);

    \Flight::route('GET /@id', [$commandes, 'show']);
    \Flight::route('POST /@id/annuler', [$commandes, 'annuler']);
}, [ClientMiddleware::class]);

use App\Controllers\TraitementCommandeController;
use App\Services\TraitementCommandeService;

$traitement = new TraitementCommandeController(
    new TraitementCommandeService(
        new CommandeRepository($pdo),
        new MouvementStockRepository($pdo)
    )
);

\Flight::group('/traitement-commandes', function () use ($traitement): void {
    \Flight::route('GET /', [$traitement, 'index']);
    \Flight::route('GET /@id', [$traitement, 'show']);
    \Flight::route('POST /@id/confirmer', [$traitement, 'confirmer']);
    \Flight::route('POST /@id/livrer', [$traitement, 'livrer']);
    \Flight::route('POST /@id/annuler', [$traitement, 'annuler']);
}, [StaffMiddleware::class]);

$historiqueCommandes = new HistoriqueCommandeController(
    new HistoriqueCommandeService(
        new HistoriqueCommandeRepository($pdo)
    )
);


\Flight::group('/historique-commandes', function () use ($historiqueCommandes): void {
    \Flight::route('GET /', [$historiqueCommandes, 'index']);
}, [StaffMiddleware::class]);