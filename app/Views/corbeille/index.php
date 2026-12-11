<?php
/** @var array<int, array{table: string, id: int, nom: string, date: string|null, type: string, supprimable: bool, raison: string|null}> $items */
?>
<div class="mb-3">
    <h2 class="h4 mb-1">Corbeille</h2>
    <p class="text-muted mb-0">
        Éléments supprimés logiquement. La suppression définitive est réservée à l’administrateur et ne peut pas être annulée.
    </p>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Élément</th>
                    <th>Type</th>
                    <th>Date de suppression</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="4" class="text-muted text-center py-4">La corbeille est vide.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= e($item['nom']) ?></td>
                            <td><?= e($item['type']) ?></td>
                            <td><?= e($item['date']) ?></td>
                            <td class="text-end">
                                <form method="post" action="/corbeille/restaurer" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="table" value="<?= e($item['table']) ?>">
                                    <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Restaurer
                                    </button>
                                </form>

                                <?php if ($item['supprimable']): ?>
                                    <form method="post" action="/corbeille/supprimer" class="d-inline ms-1"
                                          data-confirm="Supprimer définitivement « <?= e($item['nom']) ?> » ? Cette action est irréversible.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="table" value="<?= e($item['table']) ?>">
                                        <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash3 me-1"></i>Supprimer
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger ms-1" disabled
                                            title="<?= e($item['raison'] ?? '') ?>">
                                        <i class="bi bi-trash3 me-1"></i>Supprimer
                                    </button>
                                    <span class="d-block small text-muted mt-1"><?= e($item['raison'] ?? '') ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
