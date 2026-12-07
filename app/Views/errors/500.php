<?php
/** @var string|null $title */
/** @var string|null $message */
?>
<div class="text-center py-5">
    <p class="display-1 fw-bold text-danger mb-0">500</p>
    <h2 class="h4 mt-2">Erreur interne</h2>
    <p class="text-muted">
        <?= e($message !== null && $message !== ''
            ? $message
            : 'Une erreur inattendue est survenue. Réessayez ou contactez l\'administrateur.') ?>
    </p>
    <a href="/" class="btn btn-primary"><i class="bi bi-house me-1"></i>Retour au tableau de bord</a>
</div>