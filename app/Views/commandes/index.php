<?php
/** @var array<int, App\Models\Commande> $commandes */
/** @var App\Core\Paginator $paginator */
/** @var array{statut: string} $filtres */
/** @var string $tri */
/** @var string $direction */
?>
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
    <div>
        <h2 class="h4 mb-1">Mes commandes</h2>
        <p class="text-muted mb-0">Suivi de vos demandes.</p>
    </div>
    <a href="/commandes/panier" class="btn btn-primary">
        <i class="bi bi-cart3 me-1"></i>Mon panier
    </a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="/commandes" class="row g-2 align-items-end">
            <div class="col-8 col-md-4">
                <label for="statut" class="form-label">Statut</label>
                <select class="form-select" id="statut" name="statut">
                    <option value="">Tous</option>
                    <?php foreach (App\Models\Commande::STATUTS as $code => $libelle): ?>
                        <option value="<?= e($code) ?>" <?= $filtres['statut'] === $code ? 'selected' : '' ?>>
                            <?= e($libelle) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-4 col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">Filtrer</button>
            </div>
        </form>
    </div>
</div>

<?php if ($commandes === []): ?>
    <?php
    $message = 'Vous n\'avez encore aucune commande.';
    $actionUrl = '/commandes/panier';
    $actionLabel = 'Commencer un panier';
    require __DIR__ . '/../partials/empty.php';
    ?>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <?= tri_entete('reference', 'Référence', $tri, $direction) ?>
                        <?= tri_entete('date_creation', 'Date', $tri, $direction) ?>
                        <?= tri_entete('articles', 'Articles', $tri, $direction, 'text-center') ?>
                        <?= tri_entete('total', 'Total', $tri, $direction, 'text-end') ?>
                        <?= tri_entete('statut', 'Statut', $tri, $direction) ?>
                        <th class="table-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($commandes as $commande): ?>
                        <tr>
                            <td><code><?= e($commande->reference) ?></code></td>
                            <td><?= e(substr($commande->dateCreation, 0, 16)) ?></td>
                            <td class="text-center"><?= $commande->nombreLignes ?></td>
                            <td class="text-end fw-semibold"><?= money($commande->montantTotal) ?></td>
                            <td><?= badge_statut_commande($commande->statut) ?></td>
                            <td class="table-actions">
                                <a href="/commandes/<?= $commande->id ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php require __DIR__ . '/../partials/pagination.php'; ?>
<?php endif; ?>