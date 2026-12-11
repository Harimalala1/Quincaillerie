<?php
/** @var App\Models\Utilisateur $utilisateur */
/** @var string|null $emailEnAttente */
$u = $utilisateur;
$errors = form_errors();
?>
<h2 class="h4 mb-3">Mon profil</h2>
<div class="card border-0 shadow-sm mb-4"><div class="card-body">
<div class="d-flex align-items-center gap-3 mb-4"><span class="app-avatar fs-4"><?= e($u->initiales()) ?></span><div><h3 class="h5 mb-1"><?= e($u->nom) ?></h3><span class="badge text-bg-secondary"><?= e($u->libelleRole()) ?></span></div></div>
<dl class="row mb-0"><dt class="col-sm-4">Adresse e-mail</dt><dd class="col-sm-8">
<?= e($u->email) ?>
<?php if ($u->estEmailVerifie()): ?>
    <span class="badge text-bg-success ms-1">Vérifiée</span>
<?php else: ?>
    <span class="badge text-bg-warning ms-1">Non vérifiée</span>
<?php endif; ?>
</dd><dt class="col-sm-4">Téléphone</dt><dd class="col-sm-8"><?= e($u->telephone ?: 'Non renseigné') ?></dd><dt class="col-sm-4">Adresse</dt><dd class="col-sm-8"><?= e($u->adresse ?: 'Non renseignée') ?></dd><dt class="col-sm-4">Compte créé le</dt><dd class="col-sm-8"><?= e($u->dateCreation) ?></dd></dl>
</div></div>

<div class="card border-0 shadow-sm"><div class="card-body">
<h3 class="h5 mb-3">Changer d'adresse e-mail</h3>
<p class="text-muted small">
    Le lien de confirmation part vers la nouvelle adresse. L'ancienne adresse
    reste active jusqu'à la confirmation.
</p>

<?php if ($emailEnAttente !== null): ?>
    <div class="alert alert-info small">
        Nouvelle adresse en attente de confirmation : <strong><?= e($emailEnAttente) ?></strong>
    </div>
<?php endif; ?>

<?php if (isset($errors['email'])): ?>
    <div class="alert alert-danger small"><?= e($errors['email']) ?></div>
<?php endif; ?>

<form method="post" action="/profil/email" data-once novalidate>
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="email" class="form-label required">Nouvelle adresse e-mail</label>
        <input type="email"
               class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
               id="email"
               name="email"
               value="<?= e(old('email')) ?>"
               autocomplete="email"
               required>
        <div class="invalid-feedback"><?= e($errors['email'] ?? '') ?></div>
    </div>
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-envelope-check me-2"></i>Envoyer le lien de confirmation
    </button>
</form>

<?php if (!$u->estEmailVerifie()): ?>
    <hr>
    <a href="/verifier-email" class="btn btn-outline-warning btn-sm">
        <i class="bi bi-envelope-exclamation me-1"></i>Vérifier mon adresse actuelle
    </a>
<?php endif; ?>
</div></div>
