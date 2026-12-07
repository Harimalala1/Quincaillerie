<?php
/** @var string|null $title */
/** @var string|null $message */
?>
<div class="text-center py-5">
    <p class="display-1 fw-bold text-warning mb-0">419</p>
    <h2 class="h4 mt-2">Session expirée</h2>
    <p class="text-muted">
        <?= e($message !== null && $message !== ''
            ? $message
            : 'Votre session a expiré. Rechargez la page et recommencez.') ?>
    </p>
    <a href="/login" class="btn btn-primary"><i class="bi bi-box-arrow-in-right me-1"></i>Se reconnecter</a>
</div>