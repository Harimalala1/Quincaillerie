<?php
/** @var array<int, array<string, mixed>> $journaux */
/** @var App\Core\Paginator $paginator */
/** @var array<string, string> $filtres */
/** @var string $tri */
/** @var string $direction */
?>
<div class="mb-3">
    <h2 class="h4 mb-1">Journal d’audit</h2>
    <p class="text-muted mb-0">Historique des actions effectuées dans l’application.</p>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form class="row g-2 align-items-end" method="get" data-recherche-auto>
            <div class="col-md-4">
                <label for="q" class="form-label">Utilisateur</label>
                <input type="search" class="form-control" id="q" name="q"
                       value="<?= e($filtres['q']) ?>" placeholder="Nom ou e-mail">
            </div>
            <div class="col-md-4">
                <label for="action" class="form-label">Action</label>
                <input type="search" class="form-control" id="action" name="action"
                       value="<?= e($filtres['action']) ?>" placeholder="Ex. PRODUIT_CREATION">
            </div>
            <div class="col-md-4">
                <label for="type" class="form-label">Entité</label>
                <select class="form-select" id="type" name="type">
                    <option value="">Toutes les entités</option>
                    <?php foreach (['utilisateur', 'produit', 'categorie', 'fournisseur', 'commande', 'mouvement_stock'] as $type): ?>
                        <option value="<?= e($type) ?>" <?= $filtres['type'] === $type ? 'selected' : '' ?>>
                            <?= e(ucfirst(str_replace('_', ' ', $type))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
                <button class="btn btn-primary">
                    <i class="bi bi-search me-1"></i>Filtrer
                </button>
                <a class="btn btn-outline-secondary" href="/journal">Réinitialiser</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <?= tri_entete('date_creation', 'Date', $tri, $direction) ?>
                    <?= tri_entete('utilisateur', 'Utilisateur', $tri, $direction) ?>
                    <?= tri_entete('action', 'Action', $tri, $direction) ?>
                    <?= tri_entete('type_entite', 'Entité', $tri, $direction) ?>
                    <th>Détails</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$journaux): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Aucune entrée trouvée.</td></tr>
                <?php else: ?>
                    <?php foreach ($journaux as $j): ?>
                        <tr>
                            <td class="text-nowrap"><?= e((string) $j['date_creation']) ?></td>
                            <td>
                                <?= e($j['utilisateur_nom'] ?? 'Système') ?>
                                <small class="d-block text-muted"><?= e($j['utilisateur_email'] ?? '') ?></small>
                            </td>
                            <td><span class="badge text-bg-secondary"><?= e($j['action']) ?></span></td>
                            <td>
                                <?= e($j['type_entite']) ?>
                                <?= $j['entite_id'] !== null ? ' #' . e((string) $j['entite_id']) : '' ?>
                            </td>
                            <td class="small text-muted"><?= e((string) ($j['details'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">
        <?php require __DIR__ . '/../partials/pagination.php'; ?>
    </div>
</div>
