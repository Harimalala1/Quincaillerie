<?php
/** @var string|null $title */
$errors = form_errors();
?>
<p class="text-muted small mb-3">
    Indiquez votre adresse e-mail. Nous enverrons un lien valable 60 minutes.
</p>

<form method="post" action="/mot-de-passe-oublie" novalidate>
    <?= csrf_field() ?>

    <div class="mb-4">
        <label for="email" class="form-label required">Adresse e-mail</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email"
                   class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                   id="email"
                   name="email"
                   value="<?= e(old('email')) ?>"
                   autocomplete="username"
                   required
                   autofocus>
            <div class="invalid-feedback"><?= e($errors['email'] ?? '') ?></div>
        </div>
    </div>

    <button type="submit" class="btn btn-primary w-100">
        <i class="bi bi-send me-2"></i>Envoyer le lien
    </button>
</form>

<div class="text-center mt-3">
    <a href="/login" class="small">Retour à la connexion</a>
</div>
