<?php
/**
 * @var array<int, array{label: string, url?: string}> $breadcrumbs
 */

if (!isset($breadcrumbs) || $breadcrumbs === []) {
    return;
}
?>

<nav aria-label="Fil d'Ariane" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <?php foreach ($breadcrumbs as $index => $item): ?>
            <?php $dernier = $index === array_key_last($breadcrumbs); ?>

            <?php if ($dernier): ?>
                <li class="breadcrumb-item active" aria-current="page">
                    <?= e($item['label']) ?>
                </li>
            <?php else: ?>
                <li class="breadcrumb-item">
                    <?php if (!empty($item['url'])): ?>
                        <a href="<?= e($item['url']) ?>" class="text-decoration-none">
                            <?= e($item['label']) ?>
                        </a>
                    <?php else: ?>
                        <?= e($item['label']) ?>
                    <?php endif; ?>
                </li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
