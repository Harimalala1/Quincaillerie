<?php
/** @var App\Models\Utilisateur $utilisateur */
$errors = form_errors();
$nom = (string) old('nom', $utilisateur->nom);
$email = (string) old('email', $utilisateur->email);
$telephone = (string) old('telephone', $utilisateur->telephone ?? '');
$adresse = (string) old('adresse', $utilisateur->adresse ?? '');
$role = (string) old('role', $utilisateur->role);
$actif = (string) old('actif', $utilisateur->actif ? '1' : '0');
$estMoiMeme = auth_user()?->id === $utilisateur->id;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 mb-0">Modifier « <?= e($utilisateur->nom) ?> »</h2>
    <a href="/utilisateurs/<?= $utilisateur->id ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Retour
    </a>
</div>

<?php if (isset($errors['general'])): ?>
    <div class="alert alert-danger"><?= e($errors['general']) ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="post" action="/utilisateurs/<?= $utilisateur->id ?>" data-once novalidate>
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="nom" class="form-label required">Nom complet</label>
                    <input type="text" class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>"
                           id="nom" name="nom" value="<?= e($nom) ?>" required>
                    <div class="invalid-feedback"><?= e($errors['nom'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="email" class="form-label required">Adresse e-mail</label>
                    <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                           id="email" name="email" value="<?= e($email) ?>" required>
                    <div class="invalid-feedback"><?= e($errors['email'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="telephone" class="form-label">Téléphone</label>
                    <input type="text" class="form-control <?= isset($errors['telephone']) ? 'is-invalid' : '' ?>"
                           id="telephone" name="telephone" value="<?= e($telephone) ?>">
                    <div class="invalid-feedback"><?= e($errors['telephone'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="role" class="form-label required">Rôle</label>
                    <select class="form-select <?= isset($errors['role']) ? 'is-invalid' : '' ?>"
                            id="role" name="role" <?= $estMoiMeme ? 'disabled' : '' ?>>
                        <option value="gestionnaire" <?= $role === 'gestionnaire' ? 'selected' : '' ?>>Gestionnaire</option>
                        <option value="administrateur" <?= $role === 'administrateur' ? 'selected' : '' ?>>Administrateur</option>
                        <option value="client" <?= $role === 'client' ? 'selected' : '' ?>>Client</option>
                    </select>
                    <?php if ($estMoiMeme): ?>
                        <input type="hidden" name="role" value="<?= e($utilisateur->role) ?>">
                        <div class="form-text">Vous ne pouvez pas modifier votre propre rôle.</div>
                    <?php endif; ?>
                    <div class="invalid-feedback"><?= e($errors['role'] ?? '') ?></div>
                </div>

                <div class="col-12">
                    <label for="adresse" class="form-label">Adresse</label>
                    <textarea class="form-control <?= isset($errors['adresse']) ? 'is-invalid' : '' ?>"
                              id="adresse" name="adresse" rows="2"><?= e($adresse) ?></textarea>
                    <div class="invalid-feedback"><?= e($errors['adresse'] ?? '') ?></div>
                </div>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch"
                               id="actif" name="actif" value="1" <?= $actif === '1' ? 'checked' : '' ?>
                               <?= $estMoiMeme ? 'disabled' : '' ?>>
                        <label class="form-check-label" for="actif">Compte actif</label>
                    </div>
                    <?php if ($estMoiMeme): ?>
                        <input type="hidden" name="actif" value="1">
                    <?php endif; ?>
                    <?php if (isset($errors['actif'])): ?>
                        <div class="text-danger small mt-1"><?= e($errors['actif']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="/utilisateurs/<?= $utilisateur->id ?>" class="btn btn-outline-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>