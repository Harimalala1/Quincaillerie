<?php
/** @var App\Models\Fournisseur $fournisseur */
$errors = form_errors();
$nom = (string) old('nom', $fournisseur->nom);
$telephone = (string) old('telephone', $fournisseur->telephone ?? '');
$email = (string) old('email', $fournisseur->email ?? '');
$adresse = (string) old('adresse', $fournisseur->adresse ?? '');
$description = (string) old('description', $fournisseur->description ?? '');
$actif = (string) old('actif', $fournisseur->actif ? '1' : '0');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 mb-0">Modifier « <?= e($fournisseur->nom) ?> »</h2>
    <a href="/fournisseurs/<?= $fournisseur->id ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Retour
    </a>
</div>

<?php if (isset($errors['general'])): ?>
    <div class="alert alert-danger"><?= e($errors['general']) ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="post" action="/fournisseurs/<?= $fournisseur->id ?>" data-once novalidate>
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="nom" class="form-label required">Nom / raison sociale</label>
                    <input type="text" class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>"
                           id="nom" name="nom" value="<?= e($nom) ?>" required autofocus>
                    <div class="invalid-feedback"><?= e($errors['nom'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="telephone" class="form-label">Téléphone</label>
                    <input type="text" class="form-control <?= isset($errors['telephone']) ? 'is-invalid' : '' ?>"
                           id="telephone" name="telephone" value="<?= e($telephone) ?>">
                    <div class="invalid-feedback"><?= e($errors['telephone'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="email" class="form-label">Adresse e-mail</label>
                    <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                           id="email" name="email" value="<?= e($email) ?>">
                    <div class="invalid-feedback"><?= e($errors['email'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="adresse" class="form-label">Adresse</label>
                    <input type="text" class="form-control <?= isset($errors['adresse']) ? 'is-invalid' : '' ?>"
                           id="adresse" name="adresse" value="<?= e($adresse) ?>">
                    <div class="invalid-feedback"><?= e($errors['adresse'] ?? '') ?></div>
                </div>

                <div class="col-12">
                    <label for="description" class="form-label">Notes / conditions</label>
                    <textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                              id="description" name="description" rows="3"><?= e($description) ?></textarea>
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
                <a href="/fournisseurs/<?= $fournisseur->id ?>" class="btn btn-outline-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>