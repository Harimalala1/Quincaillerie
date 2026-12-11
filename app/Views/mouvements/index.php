<?php
/** @var array<int, App\Models\MouvementStock> $mouvements */
/** @var App\Core\Paginator $paginator */
/** @var array<string, string> $filtres */
/** @var string $tri */
/** @var string $direction */
/** @var array<int, App\Models\Produit> $produits */
/** @var array<int, array{id: int, nom: string}> $categories */
/** @var array<int, array{id: int, nom: string}> $fournisseurs */
/** @var array<int, array{id: int, nom: string}> $utilisateurs */

$badgeType = static function (string $type): string {
    return match ($type) {
        'initialisation' => '<span class="badge text-bg-primary">Initialisation</span>',
        'entree' => '<span class="badge text-bg-success">Entrée</span>',
        default => '<span class="badge text-bg-warning">Sortie</span>',
    };
};
?>
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
    <div>
        <h2 class="h4 mb-1">Historique des mouvements</h2>
        <p class="text-muted mb-0">Toutes les entrées, sorties et initialisations de stock.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="/mouvements/entree" class="btn btn-outline-success">
            <i class="bi bi-box-arrow-in-down me-1"></i>Entrée
        </a>
        <a href="/mouvements/sortie" class="btn btn-outline-warning">
            <i class="bi bi-box-arrow-up me-1"></i>Sortie
        </a>
        <a href="/mouvements/initialisation" class="btn btn-outline-primary">
            <i class="bi bi-flag me-1"></i>Initialisation
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="/mouvements" class="row g-2 align-items-end" data-recherche-auto>
            <div class="col-12 col-lg-3">
                <label for="q" class="form-label">Recherche</label>
                <input type="search" class="form-control" id="q" name="q"
                       value="<?= e($filtres['q']) ?>" placeholder="Produit, motif, document">
            </div>

            <div class="col-6 col-lg-2">
                <label for="type" class="form-label">Type</label>
                <select class="form-select" id="type" name="type">
                    <option value="">Tous</option>
                    <option value="initialisation" <?= $filtres['type'] === 'initialisation' ? 'selected' : '' ?>>Initialisation</option>
                    <option value="entree" <?= $filtres['type'] === 'entree' ? 'selected' : '' ?>>Entrée</option>
                    <option value="sortie" <?= $filtres['type'] === 'sortie' ? 'selected' : '' ?>>Sortie</option>
                </select>
            </div>

            <div class="col-6 col-lg-3">
                <label for="produit" class="form-label">Produit</label>
                <select class="form-select" id="produit" name="produit">
                    <option value="">Tous</option>
                    <?php foreach ($produits as $produit): ?>
                        <option value="<?= $produit->id ?>" <?= $filtres['produit'] === (string) $produit->id ? 'selected' : '' ?>>
                            <?= e($produit->nom) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-lg-2">
                <label for="categorie" class="form-label">Catégorie</label>
                <select class="form-select" id="categorie" name="categorie">
                    <option value="">Toutes</option>
                    <?php foreach ($categories as $categorie): ?>
                        <option value="<?= $categorie['id'] ?>" <?= $filtres['categorie'] === (string) $categorie['id'] ? 'selected' : '' ?>>
                            <?= e($categorie['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-lg-2">
                <label for="fournisseur" class="form-label">Fournisseur</label>
                <select class="form-select" id="fournisseur" name="fournisseur">
                    <option value="">Tous</option>
                    <?php foreach ($fournisseurs as $fournisseur): ?>
                        <option value="<?= $fournisseur['id'] ?>" <?= $filtres['fournisseur'] === (string) $fournisseur['id'] ? 'selected' : '' ?>>
                            <?= e($fournisseur['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-lg-2">
                <label for="utilisateur" class="form-label">Opérateur</label>
                <select class="form-select" id="utilisateur" name="utilisateur">
                    <option value="">Tous</option>
                    <?php foreach ($utilisateurs as $utilisateur): ?>
                        <option value="<?= $utilisateur['id'] ?>" <?= $filtres['utilisateur'] === (string) $utilisateur['id'] ? 'selected' : '' ?>>
                            <?= e($utilisateur['nom']) ?>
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
                <a href="/mouvements" class="btn btn-outline-secondary">Réinitialiser</a>
            </div>
        </form>
    </div>
</div>

<?php if ($mouvements === []): ?>
    <?php
    $message = 'Aucun mouvement ne correspond aux critères.';
    $actionUrl = '/mouvements/entree';
    $actionLabel = 'Enregistrer une entrée';
    require __DIR__ . '/../partials/empty.php';
    ?>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <?= tri_entete('date_mouvement', 'Date', $tri, $direction) ?>
                        <?= tri_entete('produit', 'Produit', $tri, $direction) ?>
                        <?= tri_entete('type', 'Type', $tri, $direction) ?>
                        <?= tri_entete('quantite', 'Quantité', $tri, $direction, 'text-end') ?>
                        <th>Motif</th>
                        <th>Document</th>
                        <?= tri_entete('utilisateur', 'Opérateur', $tri, $direction) ?>
                        <th class="table-actions"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mouvements as $mouvement): ?>
                        <tr>
                            <td class="text-nowrap"><?= e(substr($mouvement->dateMouvement, 0, 16)) ?></td>
                            <td>
                                <a href="/produits/<?= $mouvement->produitId ?>" class="text-decoration-none fw-semibold">
                                    <?= e($mouvement->produitNom ?? '—') ?>
                                </a>
                                <div class="small text-muted"><code><?= e($mouvement->produitReference ?? '') ?></code></div>
                            </td>
                            <td><?= $badgeType($mouvement->typeMouvement) ?></td>
                            <td class="text-end fw-semibold <?= $mouvement->estSortie() ? 'text-danger' : 'text-success' ?>">
                                <?= $mouvement->signe() ?> <?= qte($mouvement->quantite) ?>
                                <span class="text-muted small"><?= e($mouvement->unite ?? '') ?></span>
                            </td>
                            <td><?= e($mouvement->motif) ?></td>
                            <td><?= e($mouvement->referenceDocument ?? '—') ?></td>
                            <td><?= e($mouvement->utilisateurNom ?? '—') ?></td>
                            <td class="table-actions">
                                <a href="/mouvements/<?= $mouvement->id ?>" class="btn btn-sm btn-outline-secondary"
                                   data-bs-toggle="tooltip" title="Détail">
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