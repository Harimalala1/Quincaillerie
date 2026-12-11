<?php
/** @var array<int, App\Models\Commande> $commandes */
/** @var App\Core\Paginator $paginator */
/** @var array<string, string> $filtres */
/** @var string $tri */
/** @var string $direction */
/** @var array<int, array{id: int, nom: string}> $clients */
?>
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
    <div>
        <h2 class="h4 mb-1">Commandes à traiter</h2>
        <p class="text-muted mb-0">Confirmer, livrer ou annuler les commandes clients.</p>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="/traitement-commandes" class="row g-2 align-items-end" data-recherche-auto>
            <div class="col-12 col-lg-3">
                <label for="q" class="form-label">Recherche</label>
                <input type="search" class="form-control" id="q" name="q"
                       value="<?= e($filtres['q']) ?>" placeholder="Référence ou client">
            </div>

            <div class="col-6 col-lg-2">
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

            <div class="col-6 col-lg-3">
                <label for="client" class="form-label">Client</label>
                <select class="form-select" id="client" name="client">
                    <option value="">Tous</option>
                    <?php foreach ($clients as $client): ?>
                        <option value="<?= $client['id'] ?>" <?= $filtres['client'] === (string) $client['id'] ? 'selected' : '' ?>>
                            <?= e($client['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-lg-2">
                <label for="date_debut" class="form-label">Du</label>
                <input type="date" class="form-control" id="date_debut" name="date_debut"
                       value="<?= e($filtres['date_debut']) ?>">
            </div>

            <div class="col-6 col-lg-2">
                <label for="date_fin" class="form-label">Au</label>
                <input type="date" class="form-control" id="date_fin" name="date_fin"
                       value="<?= e($filtres['date_fin']) ?>">
            </div>

            <div class="col-12 d-flex gap-2 mt-2">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="bi bi-funnel me-1"></i>Filtrer
                </button>
                <a href="/traitement-commandes" class="btn btn-outline-secondary">Réinitialiser</a>
            </div>
        </form>
    </div>
</div>

<?php if ($commandes === []): ?>
    <?php
    $message = 'Aucune commande ne correspond aux critères.';
    require __DIR__ . '/../partials/empty.php';
    ?>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <?= tri_entete('reference', 'Référence', $tri, $direction) ?>
                        <?= tri_entete('client', 'Client', $tri, $direction) ?>
                        <?= tri_entete('date_creation', 'Date', $tri, $direction) ?>
                        <?= tri_entete('articles', 'Articles', $tri, $direction, 'text-center') ?>
                        <?= tri_entete('total', 'Total', $tri, $direction, 'text-end') ?>
                        <?= tri_entete('statut', 'Statut', $tri, $direction) ?>
                        <th>Traitée par</th>
                        <th class="table-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($commandes as $commande): ?>
                        <tr>
                            <td><code><?= e($commande->reference) ?></code></td>
                            <td><?= e($commande->clientNom ?? '—') ?></td>
                            <td><?= e(substr($commande->dateCreation, 0, 16)) ?></td>
                            <td class="text-center"><?= $commande->nombreLignes ?></td>
                            <td class="text-end fw-semibold"><?= money($commande->montantTotal) ?></td>
                            <td><?= badge_statut_commande($commande->statut) ?></td>
                            <td><?= e($commande->traiteeParNom ?? '—') ?></td>
                            <td class="table-actions">
                                <a href="/traitement-commandes/<?= $commande->id ?>" class="btn btn-sm btn-outline-secondary">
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