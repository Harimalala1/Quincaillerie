<?php
/** @var App\Core\Paginator|null $paginator */
if (!isset($paginator) || !$paginator instanceof \App\Core\Paginator || $paginator->dernierPage() <= 1) {
    return;
}
?>
<div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 mt-3">
    <p class="text-muted small mb-0">
        Affichage de <strong><?= $paginator->de() ?></strong>
        à <strong><?= $paginator->a() ?></strong>
        sur <strong><?= $paginator->total() ?></strong> résultat(s)
    </p>

    <nav aria-label="Pagination">
        <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $paginator->aPrecedent() ? '' : 'disabled' ?>">
                <a class="page-link" href="<?= e($paginator->url(max(1, $paginator->page() - 1))) ?>"
                   aria-label="Page précédente">
                    <i class="bi bi-chevron-left"></i>
                </a>
            </li>

            <?php if ($paginator->pages()[0] > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="<?= e($paginator->url(1)) ?>">1</a>
                </li>
                <?php if ($paginator->pages()[0] > 2): ?>
                    <li class="page-item disabled"><span class="page-link">…</span></li>
                <?php endif; ?>
            <?php endif; ?>

            <?php foreach ($paginator->pages() as $page): ?>
                <li class="page-item <?= $page === $paginator->page() ? 'active' : '' ?>">
                    <a class="page-link" href="<?= e($paginator->url($page)) ?>"><?= $page ?></a>
                </li>
            <?php endforeach; ?>

            <?php $derniere = $paginator->dernierPage(); ?>
            <?php if (end($paginator->pages()) < $derniere): ?>
                <?php if (end($paginator->pages()) < $derniere - 1): ?>
                    <li class="page-item disabled"><span class="page-link">…</span></li>
                <?php endif; ?>
                <li class="page-item">
                    <a class="page-link" href="<?= e($paginator->url($derniere)) ?>"><?= $derniere ?></a>
                </li>
            <?php endif; ?>

            <li class="page-item <?= $paginator->aSuivant() ? '' : 'disabled' ?>">
                <a class="page-link" href="<?= e($paginator->url(min($derniere, $paginator->page() + 1))) ?>"
                   aria-label="Page suivante">
                    <i class="bi bi-chevron-right"></i>
                </a>
            </li>
        </ul>
    </nav>
</div>