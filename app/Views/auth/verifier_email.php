<?php
/** @var string|null $title */
/** @var string|null $emailEnAttente */
$utilisateur = auth_user();
?>
<div class="alert alert-warning small">
    <i class="bi bi-envelope-exclamation me-1"></i>
    Votre adresse e-mail n'est pas encore vérifiée. Ouvrez le lien reçu pour
    débloquer toutes les pages.
</div>

<dl class="row small mb-4">
    <dt class="col-5">Adresse du compte</dt>
    <dd class="col-7 mb-1"><?= e($utilisateur?->email ?? '') ?></dd>
    <?php if ($emailEnAttente !== null): ?>
        <dt class="col-5">Nouvelle adresse</dt>
        <dd class="col-7 mb-1"><?= e($emailEnAttente) ?></dd>
        <dt class="col-5">Ancienne adresse</dt>
        <dd class="col-7 mb-0 text-muted">Conservée jusqu'à la confirmation.</dd>
    <?php endif; ?>
</dl>

<p class="text-muted small mb-3">
    Vous pouvez demander un nouveau lien. Il reste valable 24 heures et ne sert qu'une fois.
</p>

<form method="post" action="/verifier-email/renvoyer" data-once class="mb-3">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-primary w-100">
        <i class="bi bi-send me-2"></i>Renvoyer le lien
    </button>
</form>

<form method="post" action="/logout" class="text-center">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-link btn-sm text-muted">Se déconnecter</button>
</form>
