<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Gestion de stock StockEasy">
    <title><?= e($title ?? 'StockEasy') ?> | StockEasy</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
    <script src="/assets/js/app.js" defer></script>
</head>
<body>
    <aside class="sidebar">
        <a class="brand" href="/">StockEasy</a>
        <nav aria-label="Navigation principale">
            <a href="/">Tableau de bord</a>
            <a href="/produits">Produits</a>
        </nav>
    </aside>
    <main class="main-content">
        <header class="topbar">
            <span>Gestion de stock</span>
            <span class="user-label">Espace de travail</span>
        </header>
        <section class="page-content">
            <?= $content ?>
        </section>
    </main>
</body>
</html>
