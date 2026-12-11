<?php
/** @var string|null $title */
/** @var bool $succes */
/** @var string $message */
/** @var bool $connecte */
?>
<div class="text-center mb-4">
    <span class="fs-1 text-<?= $succes ? 'success' : 'danger' ?>">
        <i class="bi <?= $succes ? 'bi-patch-check' : 'bi-x-circle' ?>"></i>
    </span>
</div>

<p class="text-center mb-4"><?= e($message) ?></p>

<?php if ($connecte): ?>
    <a href="/" class="btn btn-primary w-100">
        <i class="bi bi-house me-2"></i>Aller à l'accueil
    </a>
<?php else: ?>
    <a href="/login" class="btn btn-primary w-100">
        <i class="bi bi-box-arrow-in-right me-2"></i>Se connecter
    </a>
<?php endif; ?>
