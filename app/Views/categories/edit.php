<?php
/** @var App\Models\Categorie $categorie */
$errors = form_errors();
$nom = (string) old('nom', $categorie->nom);
$description = (string) old('description', $categorie->description ?? '');
$actif = (string) old('actif', $categorie->actif ? '1' : '0');
?>
<!-- <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 mb-0">Modifier « <?= e($categorie->nom) ?> »</h2>
    <a href="/categories" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Retour
    </a>
</div> -->
<div class="mb-3">
    <h2 class="h4 mb-0">
        Modifier « <?= e($categorie->nom) ?> »
    </h2>
</div>
<?php if (isset($errors['general'])): ?>
    <div class="alert alert-danger"><?= e($errors['general']) ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="post" action="/categories/<?= $categorie->id ?>" data-once novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="nom" class="form-label required">Nom</label>
                <input type="text" class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>"
                       id="nom" name="nom" value="<?= e($nom) ?>" required autofocus>
                <div class="invalid-feedback"><?= e($errors['nom'] ?? '') ?></div>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                          id="description" name="description" rows="3"><?= e($description) ?></textarea>
                <div class="invalid-feedback"><?= e($errors['description'] ?? '') ?></div>
            </div>

            <div class="form-check form-switch mb-4">
                <input class="form-check-input" type="checkbox" role="switch"
                       id="actif" name="actif" value="1" <?= $actif === '1' ? 'checked' : '' ?>>
                <label class="form-check-label" for="actif">Catégorie active</label>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="/categories" class="btn btn-outline-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>