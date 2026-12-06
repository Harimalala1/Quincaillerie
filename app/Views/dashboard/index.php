<div class="page-heading">
    <div>
        <p class="eyebrow">Vue d'ensemble</p>
        <h1>Tableau de bord</h1>
    </div>
    <a class="button button-primary" href="/produits/nouveau">Ajouter un produit</a>
</div>

<div class="stats-grid">
    <article class="stat-card">
        <span>Produits actifs</span>
        <strong><?= e($stats['product_count']) ?></strong>
    </article>
    <article class="stat-card">
        <span>Stock faible</span>
        <strong><?= e($stats['low_stock_count']) ?></strong>
    </article>
    <article class="stat-card stat-card-alert">
        <span>En rupture</span>
        <strong><?= e($stats['out_of_stock_count']) ?></strong>
    </article>
</div>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Mouvements de stock</h2>
            <p>Entrées et sorties des 7 derniers jours</p>
        </div>
    </div>
    <div class="chart-container">
        <canvas id="stock-movements-chart"
            data-chart="<?= e(json_encode($chart, JSON_THROW_ON_ERROR)) ?>"
            aria-label="Graphique des mouvements de stock sur les sept derniers jours"></canvas>
    </div>
</section>
