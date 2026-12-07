<?php
/** @var string $content */
/** @var string|null $title */
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Connexion') ?> | StockEasy</title>
    <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
    <script src="/assets/js/bootstrap.bundle.min.js" defer></script>
    <script src="/assets/js/app.js" defer></script>
</head>
<body class="app-auth-body">
    <main class="app-auth-wrapper">
        <div class="app-auth-card card shadow-lg border-0">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <span class="app-auth-logo"><i class="bi bi-box-seam"></i></span>
                    <h1 class="h4 mt-3 mb-1">StockEasy</h1>
                    <p class="text-muted small mb-0">Gestion de stock de la quincaillerie</p>
                </div>

                <?php require __DIR__ . '/../partials/flash.php'; ?>
                <?= $content ?>
            </div>
        </div>
        <p class="text-center text-white-50 small mt-3 mb-0">
            &copy; <?= date('Y') ?> StockEasy
        </p>
    </main>
</body>
</html>