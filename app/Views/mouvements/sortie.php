<?php
/** @var array<int, App\Models\Produit> $produits */
/** @var string $produitSelectionne */
$errors = form_errors();
$produitId = (string) old('produit_id', $produitSelectionne);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 mb-0">Nouvelle sortie de stock</h2>
    <a href="/mouvements" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Historique
    </a>
</div>

<?php if ($produits === []): ?>
    <div class="alert alert-warning">Aucun produit actif : impossible d'enregistrer une sortie.</div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="post" action="/mouvements/sortie" data-once novalidate>
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12 col-md-8">
                    <label for="produit_id" class="form-label required">Produit</label>
                    <select class="form-select <?= isset($errors['produit_id']) ? 'is-invalid' : '' ?>"
                            id="produit_id" name="produit_id" required
                            data-stock-select>
                        <option value="">— Choisir un produit —</option>
                        <?php foreach ($produits as $produit): ?>
                            <option value="<?= $produit->id ?>"
                                    data-stock="<?= e((string) $produit->quantiteDisponible) ?>"
                                    data-unite="<?= e($produit->unite) ?>"
                                    <?= $produitId === (string) $produit->id ? 'selected' : '' ?>>
                                <?= e($produit->reference) ?> — <?= e($produit->nom) ?>
                                (stock : <?= qte($produit->quantiteDisponible) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['produit_id'] ?? '') ?></div>
                    <div class="form-text" id="stockInfo">Sélectionnez un produit pour afficher son stock.</div>
                </div>

                <div class="col-12 col-md-4">
                    <label for="quantite" class="form-label required">Quantité sortie</label>
                    <input type="number" min="0.01" step="0.01"
                           class="form-control <?= isset($errors['quantite']) ? 'is-invalid' : '' ?>"
                           id="quantite" name="quantite" value="<?= e(old('quantite')) ?>" required>
                    <div class="invalid-feedback"><?= e($errors['quantite'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-4">
                    <label for="date_mouvement" class="form-label required">Date du mouvement</label>
                    <input type="date" class="form-control <?= isset($errors['date_mouvement']) ? 'is-invalid' : '' ?>"
                           id="date_mouvement" name="date_mouvement"
                           value="<?= e(old('date_mouvement', date('Y-m-d'))) ?>" required>
                    <div class="invalid-feedback"><?= e($errors['date_mouvement'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-4">
                    <label for="reference_document" class="form-label">Référence du document</label>
                    <input type="text" class="form-control <?= isset($errors['reference_document']) ? 'is-invalid' : '' ?>"
                           id="reference_document" name="reference_document"
                           value="<?= e(old('reference_document')) ?>" placeholder="Bon de sortie, ticket…">
                    <div class="invalid-feedback"><?= e($errors['reference_document'] ?? '') ?></div>
                </div>

                <div class="col-12">
                    <label for="motif" class="form-label required">Motif</label>
                    <input type="text" class="form-control <?= isset($errors['motif']) ? 'is-invalid' : '' ?>"
                           id="motif" name="motif" list="motifs-sortie" value="<?= e(old('motif')) ?>"
                           placeholder="Vente, utilisation interne, casse, perte…" required>
                    <datalist id="motifs-sortie">
                        <option value="Vente"></option>
                        <option value="Utilisation interne"></option>
                        <option value="Casse"></option>
                        <option value="Perte"></option>
                    </datalist>
                    <div class="invalid-feedback"><?= e($errors['motif'] ?? '') ?></div>
                </div>
            </div>

            <?php if (isset($errors['general'])): ?>
                <div class="alert alert-danger mt-3 mb-0"><?= e($errors['general']) ?></div>
            <?php endif; ?>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="/mouvements" class="btn btn-outline-secondary">Annuler</a>
                <button type="submit" class="btn btn-warning" <?= $produits === [] ? 'disabled' : '' ?>>
                    <i class="bi bi-box-arrow-up me-1"></i>Enregistrer la sortie
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const select = document.querySelector('[data-stock-select]');
    const info = document.getElementById('stockInfo');

    if (!select || !info) {
        return;
    }

    const afficher = () => {
        const option = select.options[select.selectedIndex];

        if (!option || !option.dataset.stock) {
            info.textContent = 'Sélectionnez un produit pour afficher son stock.';
            return;
        }

        const stock = Number(option.dataset.stock).toLocaleString('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2,
        });

        info.textContent = 'Stock disponible : ' + stock + ' ' + (option.dataset.unite || '');
    };

    select.addEventListener('change', afficher);
    afficher();
});
</script>