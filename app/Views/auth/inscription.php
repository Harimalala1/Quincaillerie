<?php
/** @var string|null $title */
$errors = form_errors();
?>
<p class="text-muted small mb-3">
    Créez votre compte client. Un lien de vérification sera envoyé à votre adresse.
</p>

<form method="post" action="/inscription" data-once novalidate>
    <?= csrf_field() ?>

    <div class="mb-3">
        <label for="nom" class="form-label required">Nom complet</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text"
                   class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>"
                   id="nom"
                   name="nom"
                   value="<?= e(old('nom')) ?>"
                   autocomplete="name"
                   required
                   autofocus>
            <div class="invalid-feedback"><?= e($errors['nom'] ?? '') ?></div>
        </div>
    </div>

    <div class="mb-3">
        <label for="email" class="form-label required">Adresse e-mail</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email"
                   class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                   id="email"
                   name="email"
                   value="<?= e(old('email')) ?>"
                   autocomplete="email"
                   required>
            <div class="invalid-feedback"><?= e($errors['email'] ?? '') ?></div>
        </div>
    </div>

    <div class="mb-3">
        <label for="telephone" class="form-label">Téléphone</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-telephone"></i></span>
            <input type="text"
                   class="form-control <?= isset($errors['telephone']) ? 'is-invalid' : '' ?>"
                   id="telephone"
                   name="telephone"
                   value="<?= e(old('telephone')) ?>"
                   autocomplete="tel">
            <div class="invalid-feedback"><?= e($errors['telephone'] ?? '') ?></div>
        </div>
    </div>

    <div class="mb-3">
        <label for="mot_de_passe" class="form-label required">Mot de passe</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password"
                   class="form-control <?= isset($errors['mot_de_passe']) ? 'is-invalid' : '' ?>"
                   id="mot_de_passe"
                   name="mot_de_passe"
                   autocomplete="new-password"
                   required>
            <div class="invalid-feedback"><?= e($errors['mot_de_passe'] ?? '') ?></div>
        </div>
    </div>

    <div class="mb-4">
        <label for="mot_de_passe_confirmation" class="form-label required">Confirmer le mot de passe</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
            <input type="password"
                   class="form-control <?= isset($errors['mot_de_passe_confirmation']) ? 'is-invalid' : '' ?>"
                   id="mot_de_passe_confirmation"
                   name="mot_de_passe_confirmation"
                   autocomplete="new-password"
                   required>
            <div class="invalid-feedback"><?= e($errors['mot_de_passe_confirmation'] ?? '') ?></div>
        </div>
    </div>

    <button type="submit" class="btn btn-primary w-100">
        <i class="bi bi-person-plus me-2"></i>Créer mon compte
    </button>
</form>

<div class="text-center mt-3">
    <a href="/login" class="small">J'ai déjà un compte</a>
</div>
