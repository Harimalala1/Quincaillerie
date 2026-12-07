<?php
/** @var string $message */
/** @var string|null $actionUrl */
/** @var string|null $actionLabel */
?>
<div class="card border-0 shadow-sm">
    <div class="card-body text-center py-5">
        <i class="bi bi-inbox fs-1 text-muted d-block mb-3"></i>
        <p class="text-muted mb-3"><?= e($message ?? 'Aucun élément à afficher.') ?></p>
        <?php if (!empty($actionUrl) && !empty($actionLabel)): ?>
            <a href="<?= e($actionUrl) ?>" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i><?= e($actionLabel) ?>
            </a>
        <?php endif; ?>
    </div>
</div>