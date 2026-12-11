<?php
/** @var array<int, App\Models\Categorie> $categories */
/** @var App\Core\Paginator $paginator */
/** @var array{q: string, actif: string} $filtres */
/** @var string $tri */
/** @var string $direction */
?>
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
    <div>
        <h2 class="h4 mb-1">Catégories</h2>
        <p class="text-muted mb-0">Classement des produits du catalogue.</p>
    </div>
    <a href="/categories/nouvelle" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Nouvelle catégorie
    </a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="/categories" class="row g-2 align-items-end" data-recherche-auto>
            <div class="col-12 col-md-7">
                <label for="q" class="form-label">Recherche</label>
                <input type="search" class="form-control" id="q" name="q"
                       value="<?= e($filtres['q']) ?>" placeholder="Nom ou description">
            </div>
            <div class="col-6 col-md-3">
                <label for="actif" class="form-label">Statut</label>
                <select class="form-select" id="actif" name="actif">
                    <option value="">Tous</option>
                    <option value="1" <?= $filtres['actif'] === '1' ? 'selected' : '' ?>>Actives</option>
                    <option value="0" <?= $filtres['actif'] === '0' ? 'selected' : '' ?>>Inactives</option>
                </select>
            </div>
            <div class="col-6 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary w-100">Filtrer</button>
                <a href="/categories" class="btn btn-outline-secondary" data-bs-toggle="tooltip" title="Réinitialiser">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<?php if ($categories === []): ?>
    <?php
    $message = 'Aucune catégorie ne correspond aux critères.';
    $actionUrl = '/categories/nouvelle';
    $actionLabel = 'Créer une catégorie';
    require __DIR__ . '/../partials/empty.php';
    ?>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <?= tri_entete('nom', 'Nom', $tri, $direction) ?>
                        <th>Description</th>
                        <?= tri_entete('nombre_produits', 'Produits actifs', $tri, $direction, 'text-center') ?>
                        <?= tri_entete('actif', 'Statut', $tri, $direction) ?>
                        <?= tri_entete('date_modification', 'Modifiée le', $tri, $direction) ?>
                        <th class="table-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $categorie): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($categorie->nom) ?></td>
                            <td class="text-muted small"><?= e($categorie->description ?? '—') ?></td>
                            <td class="text-center">
                                <span class="badge text-bg-light"><?= $categorie->nombreProduits ?></span>
                            </td>
                            <td><?= badge_actif($categorie->actif) ?></td>
                            <td><?= e(substr($categorie->dateModification, 0, 10)) ?></td>
                            <td class="table-actions">
                                <a href="/produits?categorie=<?= $categorie->id ?>" class="btn btn-sm btn-outline-secondary"
                                   data-bs-toggle="tooltip" title="Voir les produits">
                                    <i class="bi bi-box"></i>
                                </a>
                                <a href="/categories/<?= $categorie->id ?>/modifier" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="post" action="/categories/<?= $categorie->id ?>/statut" class="d-inline"
                                      data-confirm="<?= $categorie->actif ? 'Désactiver cette catégorie ?' : 'Réactiver cette catégorie ?' ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary"
                                            data-bs-toggle="tooltip"
                                            title="<?= $categorie->actif ? 'Désactiver' : 'Activer' ?>">
                                        <i class="bi <?= $categorie->actif ? 'bi-pause' : 'bi-play' ?>"></i>
                                    </button>
                                </form>
                                <form method="post" action="/categories/<?= $categorie->id ?>/supprimer" class="d-inline"
                                      data-confirm="Supprimer cette catégorie ? Elle sera placée dans la corbeille.">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="tooltip" title="Supprimer">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php require __DIR__ . '/../partials/pagination.php'; ?>
<?php endif; ?>