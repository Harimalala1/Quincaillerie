<?php
/** @var array<int, App\Models\Fournisseur> $fournisseurs */
/** @var App\Core\Paginator $paginator */
/** @var array{q: string, actif: string} $filtres */
/** @var string $tri */
/** @var string $direction */
?>
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
    <div>
        <h2 class="h4 mb-1">Fournisseurs</h2>
        <p class="text-muted mb-0">Partenaires d'approvisionnement de la quincaillerie.</p>
    </div>
    <a href="/fournisseurs/nouveau" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Nouveau fournisseur
    </a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="/fournisseurs" class="row g-2 align-items-end" data-recherche-auto>
            <div class="col-12 col-md-7">
                <label for="q" class="form-label">Recherche</label>
                <input type="search" class="form-control" id="q" name="q"
                       value="<?= e($filtres['q']) ?>" placeholder="Nom, e-mail ou téléphone">
            </div>
            <div class="col-6 col-md-3">
                <label for="actif" class="form-label">Statut</label>
                <select class="form-select" id="actif" name="actif">
                    <option value="">Tous</option>
                    <option value="1" <?= $filtres['actif'] === '1' ? 'selected' : '' ?>>Actifs</option>
                    <option value="0" <?= $filtres['actif'] === '0' ? 'selected' : '' ?>>Inactifs</option>
                </select>
            </div>
            <div class="col-6 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary w-100">Filtrer</button>
                <a href="/fournisseurs" class="btn btn-outline-secondary" data-bs-toggle="tooltip" title="Réinitialiser">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<?php if ($fournisseurs === []): ?>
    <?php
    $message = 'Aucun fournisseur ne correspond aux critères.';
    $actionUrl = '/fournisseurs/nouveau';
    $actionLabel = 'Créer un fournisseur';
    require __DIR__ . '/../partials/empty.php';
    ?>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <?= tri_entete('nom', 'Nom', $tri, $direction) ?>
                        <?= tri_entete('telephone', 'Téléphone', $tri, $direction) ?>
                        <?= tri_entete('email', 'E-mail', $tri, $direction) ?>
                        <?= tri_entete('nombre_produits', 'Produits', $tri, $direction, 'text-center') ?>
                        <?= tri_entete('actif', 'Statut', $tri, $direction) ?>
                        <?= tri_entete('date_modification', 'Modifié le', $tri, $direction) ?>
                        <th class="table-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fournisseurs as $fournisseur): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($fournisseur->nom) ?></td>
                            <td><?= e($fournisseur->telephone ?? '—') ?></td>
                            <td><?= e($fournisseur->email ?? '—') ?></td>
                            <td class="text-center"><span class="badge text-bg-light"><?= $fournisseur->nombreProduits ?></span></td>
                            <td><?= badge_actif($fournisseur->actif) ?></td>
                            <td><?= e(substr($fournisseur->dateModification, 0, 10)) ?></td>
                            <td class="table-actions">
                                <a href="/fournisseurs/<?= $fournisseur->id ?>" class="btn btn-sm btn-outline-secondary"
                                   data-bs-toggle="tooltip" title="Fiche">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="/fournisseurs/<?= $fournisseur->id ?>/modifier" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="post" action="/fournisseurs/<?= $fournisseur->id ?>/supprimer" class="d-inline"
                                      data-confirm="Supprimer ce fournisseur ? Il sera placé dans la corbeille.">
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