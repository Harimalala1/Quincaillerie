<?php
$errors = form_errors();
$role = (string) old('role', 'gestionnaire');
$actif = (string) old('actif', '1');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 mb-0">Nouvel utilisateur</h2>
    <a href="/utilisateurs" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Retour
    </a>
</div>

<?php if (isset($errors['general'])): ?>
    <div class="alert alert-danger"><?= e($errors['general']) ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="post" action="/utilisateurs" data-once novalidate>
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="nom" class="form-label required">Nom complet</label>
                    <input type="text" class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>"
                           id="nom" name="nom" value="<?= e(old('nom')) ?>" required>
                    <div class="invalid-feedback"><?= e($errors['nom'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="email" class="form-label required">Adresse e-mail</label>
                    <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                           id="email" name="email" value="<?= e(old('email')) ?>" required>
                    <div class="invalid-feedback"><?= e($errors['email'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="telephone" class="form-label">Téléphone</label>
                    <input type="text" class="form-control <?= isset($errors['telephone']) ? 'is-invalid' : '' ?>"
                           id="telephone" name="telephone" value="<?= e(old('telephone')) ?>">
                    <div class="invalid-feedback"><?= e($errors['telephone'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="role" class="form-label required">Rôle</label>
                    <select class="form-select <?= isset($errors['role']) ? 'is-invalid' : '' ?>"
                            id="role" name="role" required>
                        <option value="gestionnaire" <?= $role === 'gestionnaire' ? 'selected' : '' ?>>Gestionnaire</option>
                        <option value="administrateur" <?= $role === 'administrateur' ? 'selected' : '' ?>>Administrateur</option>
                        <option value="client" <?= $role === 'client' ? 'selected' : '' ?>>Client</option>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['role'] ?? '') ?></div>
                </div>

                <div class="col-12">
                    <label for="adresse" class="form-label">Adresse</label>
                    <textarea class="form-control <?= isset($errors['adresse']) ? 'is-invalid' : '' ?>"
                              id="adresse" name="adresse" rows="2"><?= e(old('adresse')) ?></textarea>
                    <div class="invalid-feedback"><?= e($errors['adresse'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="mot_de_passe" class="form-label required">Mot de passe</label>
                    <input type="password" class="form-control <?= isset($errors['mot_de_passe']) ? 'is-invalid' : '' ?>"
                           id="mot_de_passe" name="mot_de_passe" minlength="8" required autocomplete="new-password">
                    <div class="form-text">8 caractères minimum.</div>
                    <div class="invalid-feedback"><?= e($errors['mot_de_passe'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="mot_de_passe_confirmation" class="form-label required">Confirmation</label>
                    <input type="password" class="form-control <?= isset($errors['mot_de_passe_confirmation']) ? 'is-invalid' : '' ?>"
                           id="mot_de_passe_confirmation" name="mot_de_passe_confirmation" minlength="8" required autocomplete="new-password">
                    <div class="invalid-feedback"><?= e($errors['mot_de_passe_confirmation'] ?? '') ?></div>
                </div>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch"
                               id="actif" name="actif" value="1" <?= $actif === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="actif">Compte actif</label>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="/utilisateurs" class="btn btn-outline-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>Créer le compte
                </button>
            </div>
        </form>
    </div>
</div>