<?php
/** @var string|null $title */
$errors = form_errors();
?>
<form method="post" action="/login" data-once novalidate>
    <?= csrf_field() ?>

    <div class="mb-3">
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

    <div class="mb-4">
        <label for="mot_de_passe" class="form-label required">Mot de passe</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password"
                   class="form-control <?= isset($errors['mot_de_passe']) ? 'is-invalid' : '' ?>"
                   id="mot_de_passe"
                   name="mot_de_passe"
                   autocomplete="current-password"
                   required>
            <div class="invalid-feedback"><?= e($errors['mot_de_passe'] ?? '') ?></div>
        </div>
    </div>

    <button type="submit" class="btn btn-primary w-100">
        <i class="bi bi-box-arrow-in-right me-2"></i>Se connecter
    </button>
</form>

<p class="text-center text-muted small mt-4 mb-0">
    Admin: 'admin@gmail.com' / 'Admin@2026' <br>
    Gestionnaire: 'gestion@gmail.com' / 'Gestion@2026' <br>
    Client: 'client@gmail.com' / 'Client@2026'
</p>