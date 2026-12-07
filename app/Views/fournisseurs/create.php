<?php
$errors = form_errors();
$actif = (string) old('actif', '1');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 mb-0">Nouveau fournisseur</h2>
    <a href="/fournisseurs" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Retour
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="post" action="/fournisseurs" data-once novalidate>
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="nom" class="form-label required">Nom / raison sociale</label>
                    <input type="text" class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>"
                           id="nom" name="nom" value="<?= e(old('nom')) ?>" required autofocus>
                    <div class="invalid-feedback"><?= e($errors['nom'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="telephone" class="form-label">Téléphone</label>
                    <input type="text" class="form-control <?= isset($errors['telephone']) ? 'is-invalid' : '' ?>"
                           id="telephone" name="telephone" value="<?= e(old('telephone')) ?>">
                    <div class="invalid-feedback"><?= e($errors['telephone'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="email" class="form-label">Adresse e-mail</label>
                    <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                           id="email" name="email" value="<?= e(old('email')) ?>">
                    <div class="invalid-feedback"><?= e($errors['email'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="adresse" class="form-label">Adresse</label>
                    <input type="text" class="form-control <?= isset($errors['adresse']) ? 'is-invalid' : '' ?>"
                           id="adresse" name="adresse" value="<?= e(old('adresse')) ?>">
                    <div class="invalid-feedback"><?= e($errors['adresse'] ?? '') ?></div>
                </div>

                <div class="col-12">
                    <label for="description" class="form-label">Notes / conditions</label>
                    <textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                              id="description" name="description" rows="3"><?= e(old('description')) ?></textarea>
                    <div class="invalid-feedback"><?= e($errors['description'] ?? '') ?></div>
                </div>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch"
                               id="actif" name="actif" value="1" <?= $actif === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="actif">Fournisseur actif</label>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="/fournisseurs" class="btn btn-outline-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>