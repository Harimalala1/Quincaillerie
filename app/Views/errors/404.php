<?php
/** @var string|null $title */
/** @var string|null $message */
?>
<div class="text-center py-5">
    <p class="display-1 fw-bold text-secondary mb-0">404</p>
    <h2 class="h4 mt-2">Page introuvable</h2>
    <p class="text-muted">
        <?= e($message !== null && $message !== ''
            ? $message
            : 'La page demandée n\'existe pas ou a été déplacée.') ?>
    </p>
    <a href="/" class="btn btn-primary"><i class="bi bi-house me-1"></i>Retour au tableau de bord</a>
</div>