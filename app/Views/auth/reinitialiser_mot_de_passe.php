<?php
/** @var string|null $title */
/** @var string $jeton */
$errors = form_errors();
?>
<p class="text-muted small mb-3">
    Choisissez un nouveau mot de passe. Le lien ne peut servir qu'une seule fois.
</p>

<form method="post" action="/mot-de-passe-oublie/<?= e($jeton) ?>" data-once novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($jeton) ?>">

    <div class="mb-3">
        <label for="mot_de_passe" class="form-label required">Nouveau mot de passe</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password"
                   class="form-control <?= isset($errors['mot_de_passe']) ? 'is-invalid' : '' ?>"
                   id="mot_de_passe"
                   name="mot_de_passe"
                   autocomplete="new-password"
                   required
                   autofocus>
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
        <i class="bi bi-check2-circle me-2"></i>Enregistrer le mot de passe
    </button>
</form>

<div class="text-center mt-3">
    <a href="/mot-de-passe-oublie" class="small">Demander un nouveau lien</a>
</div>
