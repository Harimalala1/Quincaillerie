<div class="page-heading">
    <div>
        <p class="eyebrow">Catalogue</p>
        <h1>Nouveau produit</h1>
    </div>
    <a class="button button-secondary" href="/produits">Retour aux produits</a>
</div>

<section class="panel form-panel">
    <?php if (isset($error)): ?>
        <p class="form-error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>
    <form method="post" action="/produits">
        <label for="name">Nom du produit</label>
        <input id="name" name="name" type="text" maxlength="160" required
            value="<?= e($old['name'] ?? '') ?>">

        <label for="sku">Référence (SKU)</label>
        <input id="sku" name="sku" type="text" maxlength="80" required
            value="<?= e($old['sku'] ?? '') ?>">

        <div class="form-actions">
            <a class="button button-secondary" href="/produits">Annuler</a>
            <button class="button button-primary" type="submit">Enregistrer</button>
        </div>
    </form>
</section>
