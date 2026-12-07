<?php
/** @var array<int, App\Models\Produit> $produits */
/** @var string $produitSelectionne */
$errors = form_errors();
$produitId = (string) old('produit_id', $produitSelectionne);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 mb-0">Initialisation du stock</h2>
    <a href="/mouvements" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Historique
    </a>
</div>

<div class="alert alert-info">
    <i class="bi bi-info-circle me-1"></i>
    L'initialisation n'est possible qu'une seule fois par produit et doit être son premier mouvement.
</div>

<?php if ($produits === []): ?>
    <div class="alert alert-warning">
        Tous les produits actifs possèdent déjà un historique de stock. Aucune initialisation possible.
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="post" action="/mouvements/initialisation" data-once novalidate>
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12 col-md-8">
                    <label for="produit_id" class="form-label required">Produit</label>
                    <select class="form-select <?= isset($errors['produit_id']) ? 'is-invalid' : '' ?>"
                            id="produit_id" name="produit_id" required>
                        <option value="">— Choisir un produit —</option>
                        <?php foreach ($produits as $produit): ?>
                            <option value="<?= $produit->id ?>" <?= $produitId === (string) $produit->id ? 'selected' : '' ?>>
                                <?= e($produit->reference) ?> — <?= e($produit->nom) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['produit_id'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-4">
                    <label for="quantite" class="form-label required">Quantité initiale</label>
                    <input type="number" min="0.01" step="0.01"
                           class="form-control <?= isset($errors['quantite']) ? 'is-invalid' : '' ?>"
                           id="quantite" name="quantite" value="<?= e(old('quantite')) ?>" required>
                    <div class="invalid-feedback"><?= e($errors['quantite'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-4">
                    <label for="cout_unitaire" class="form-label">Coût unitaire (Ar)</label>
                    <input type="number" min="0" step="1"
                           class="form-control <?= isset($errors['cout_unitaire']) ? 'is-invalid' : '' ?>"
                           id="cout_unitaire" name="cout_unitaire" value="<?= e(old('cout_unitaire')) ?>">
                    <div class="invalid-feedback"><?= e($errors['cout_unitaire'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-4">
                    <label for="date_mouvement" class="form-label required">Date</label>
                    <input type="date" class="form-control <?= isset($errors['date_mouvement']) ? 'is-invalid' : '' ?>"
                           id="date_mouvement" name="date_mouvement"
                           value="<?= e(old('date_mouvement', date('Y-m-d'))) ?>" required>
                    <div class="invalid-feedback"><?= e($errors['date_mouvement'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-4">
                    <label for="reference_document" class="form-label">Référence</label>
                    <input type="text" class="form-control <?= isset($errors['reference_document']) ? 'is-invalid' : '' ?>"
                           id="reference_document" name="reference_document"
                           value="<?= e(old('reference_document')) ?>" placeholder="Inventaire initial…">
                    <div class="invalid-feedback"><?= e($errors['reference_document'] ?? '') ?></div>
                </div>

                <div class="col-12">
                    <label for="motif" class="form-label required">Motif</label>
                    <input type="text" class="form-control <?= isset($errors['motif']) ? 'is-invalid' : '' ?>"
                           id="motif" name="motif" value="<?= e(old('motif', 'Stock initial')) ?>" required>
                    <div class="invalid-feedback"><?= e($errors['motif'] ?? '') ?></div>
                </div>
            </div>

            <?php if (isset($errors['general'])): ?>
                <div class="alert alert-danger mt-3 mb-0"><?= e($errors['general']) ?></div>
            <?php endif; ?>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="/mouvements" class="btn btn-outline-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary" <?= $produits === [] ? 'disabled' : '' ?>>
                    <i class="bi bi-flag me-1"></i>Initialiser le stock
                </button>
            </div>
        </form>
    </div>
</div>