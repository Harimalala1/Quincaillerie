<div class="page-heading">
    <div>
        <p class="eyebrow">Catalogue</p>
        <h1>Produits</h1>
    </div>
    <a class="button button-primary" href="/produits/nouveau">Ajouter un produit</a>
</div>

<section class="panel">
    <?php if ($products === []): ?>
        <p class="empty-state">Aucun produit actif pour le moment.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Référence</th><th>Produit</th><th>Stock</th><th>Seuil minimal</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= e($product['sku']) ?></td>
                            <td><?= e($product['name']) ?></td>
                            <td><?= e($product['stock']) ?></td>
                            <td><?= e($product['minimum_stock']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
