<?php
/** @var string|null $title */
/** @var string|null $message */
?>
<div class="text-center py-5">
    <p class="display-1 fw-bold text-danger mb-0">403</p>
    <h2 class="h4 mt-2">Accès refusé</h2>
    <p class="text-muted">
        <?= e($message !== null && $message !== ''
            ? $message
            : 'Vous n\'avez pas les droits nécessaires pour accéder à cette page.') ?>
    </p>
    <a href="/" class="btn btn-primary"><i class="bi bi-house me-1"></i>Retour au tableau de bord</a>
</div>