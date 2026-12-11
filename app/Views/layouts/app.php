<?php
/** @var string $content */
/** @var string|null $title */

$utilisateur = auth_user();
$chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$estActif = static function (string $route) use ($chemin): string {
    if ($route === '/') {
        return $chemin === '/' ? 'active' : '';
    }

    // The history link is a standalone page. Do not keep it active on
    // movement forms such as /mouvements/entree or /mouvements/sortie.
    if ($route === '/mouvements') {
        return $chemin === $route ? 'active' : '';
    }

    return str_starts_with($chemin, $route) ? 'active' : '';
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SoaBat — gestion de stock d'une quincaillerie">
    <title><?= e($title ?? 'SoaBat') ?> | SoaBat</title>
    <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
    <script src="/assets/js/bootstrap.bundle.min.js" defer></script>
    <script src="/assets/js/app.js" defer></script>
</head>
<body class="app-body">

<?php if ($utilisateur !== null): ?>
    <!-- Menu latéral (écrans larges) -->
    <aside class="app-sidebar d-none d-lg-flex flex-column">
        <a class="app-brand" href="/">
            <i class="bi bi-box-seam"></i>
            <span>SoaBat</span>
        </a>
        <?php require __DIR__ . '/../partials/navigation.php'; ?>
        <div class="app-sidebar-footer">
            Quincaillerie &middot; <?= date('Y') ?>
        </div>
    </aside>

    <!-- Menu latéral (mobile) -->
    <div class="offcanvas offcanvas-start app-offcanvas" tabindex="-1" id="menuLateral" aria-labelledby="menuLateralLabel">
        <div class="offcanvas-header">
            <h2 class="offcanvas-title h5" id="menuLateralLabel">SoaBat</h2>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Fermer"></button>
        </div>
        <div class="offcanvas-body">
            <?php require __DIR__ . '/../partials/navigation.php'; ?>
        </div>
    </div>
<?php endif; ?>

<div class="<?= $utilisateur !== null ? 'app-main' : 'app-main app-main-guest' ?>">
    <header class="app-topbar">
        <?php if ($utilisateur !== null): ?>
            <button class="btn btn-outline-secondary d-lg-none"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#menuLateral"
                    aria-controls="menuLateral"
                    aria-label="Ouvrir le menu">
                <i class="bi bi-list"></i>
            </button>
        <?php else: ?>
            <a class="app-brand app-brand-inline" href="/">
                <i class="bi bi-box-seam"></i>
                <span>SoaBat</span>
            </a>
        <?php endif; ?>

        <h1 class="h5 mb-0 app-page-title"><?= e($title ?? 'SoaBat') ?></h1>

        <?php if ($utilisateur !== null): ?>
            <div class="dropdown ms-auto">
                <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2"
                        type="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                    <span class="app-avatar"><?= e($utilisateur->initiales()) ?></span>
                    <span class="d-none d-sm-inline"><?= e($utilisateur->nom) ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li>
                        <span class="dropdown-item-text small text-muted">
                            <?= e(libelle_role($utilisateur->role)) ?>
                        </span>
                    </li>
                    <li><a class="dropdown-item" href="/profil"><i class="bi bi-person me-2"></i>Mon profil</a></li>
                    <li><a class="dropdown-item" href="/parametres"><i class="bi bi-sliders me-2"></i>Paramètres</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="post" action="/logout" class="px-3 py-1">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                                <i class="bi bi-box-arrow-right me-1"></i>Déconnexion
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        <?php else: ?>
            <a href="/login" class="btn btn-primary ms-auto">
                <i class="bi bi-box-arrow-in-right me-1"></i>Connexion
            </a>
        <?php endif; ?>
    </header>


    <main class="app-content container-fluid py-4">
        <?php require __DIR__ . '/../partials/flash.php'; ?>

        <?php require __DIR__ . '/../partials/breadcrumb.php'; ?>

        <?= $content ?>
    </main>

</div>

</body>
</html>
