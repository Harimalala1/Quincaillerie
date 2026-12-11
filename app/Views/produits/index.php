<?php
/** @var array<int, App\Models\Produit> $produits */
/** @var App\Core\Paginator $paginator */
/** @var array{q: string, categorie: string, fournisseur: string, etat: string, actif: string} $filtres */
/** @var string $tri */
/** @var string $direction */
/** @var array<int, array{id: int, nom: string}> $categories */
/** @var array<int, array{id: int, nom: string}> $fournisseurs */
$staff = auth_user()?->estStaff() ?? false;
?>
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
    <div>
        <h2 class="h4 mb-1">Produits</h2>
        <p class="text-muted mb-0">Catalogue de la quincaillerie et stock disponible.</p>
    </div>
    <?php if ($staff): ?>
        <a href="/produits/nouveau" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Nouveau produit
        </a>
    <?php endif; ?>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="/produits" class="row g-2 align-items-end" data-recherche-auto>
            <div class="col-12 col-lg-3">
                <label for="q" class="form-label">Recherche</label>
                <input type="search" class="form-control" id="q" name="q"
                       value="<?= e($filtres['q']) ?>" placeholder="Nom, référence, description">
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
                <label for="etat" class="form-label">État du stock</label>
                <select class="form-select" id="etat" name="etat">
                    <option value="">Tous</option>
                    <option value="disponible" <?= $filtres['etat'] === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                    <option value="stock_faible" <?= $filtres['etat'] === 'stock_faible' ? 'selected' : '' ?>>Stock faible</option>
                    <option value="rupture" <?= $filtres['etat'] === 'rupture' ? 'selected' : '' ?>>Rupture</option>
                </select>
            </div>

            <div class="col-6 col-lg-2">
                <label for="tri" class="form-label">Trier par</label>
                <select class="form-select" id="tri" name="tri">
                    <option value="nom" <?= $tri === 'nom' ? 'selected' : '' ?>>Nom</option>
                    <option value="reference" <?= $tri === 'reference' ? 'selected' : '' ?>>Référence</option>
                    <option value="categorie" <?= $tri === 'categorie' ? 'selected' : '' ?>>Catégorie</option>
                    <option value="prix_vente" <?= $tri === 'prix_vente' ? 'selected' : '' ?>>Prix de vente</option>
                    <option value="quantite" <?= $tri === 'quantite' ? 'selected' : '' ?>>Quantité</option>
                    <option value="date_creation" <?= $tri === 'date_creation' ? 'selected' : '' ?>>Date de création</option>
                </select>
            </div>

            <div class="col-6 col-lg-1">
                <label for="direction" class="form-label">Sens</label>
                <select class="form-select" id="direction" name="direction">
                    <option value="ASC" <?= $direction === 'ASC' ? 'selected' : '' ?>>Croissant</option>
                    <option value="DESC" <?= $direction === 'DESC' ? 'selected' : '' ?>>Décroissant</option>
                </select>
            </div>

            <div class="col-12 d-flex gap-2 mt-2">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="bi bi-funnel me-1"></i>Appliquer
                </button>
                <a href="/produits" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Réinitialiser
                </a>
                <?php if ($staff): ?>
                    <span class="ms-auto small text-muted align-self-center">
                        <?= $paginator->total() ?> produit(s)
                    </span>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if ($produits === []): ?>
    <?php
    $message = 'Aucun produit ne correspond aux critères.';
    $actionUrl = $staff ? '/produits/nouveau' : null;
    $actionLabel = $staff ? 'Créer un produit' : null;
    require __DIR__ . '/../partials/empty.php';
    ?>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <?= tri_entete('reference', 'Référence', $tri, $direction) ?>
                        <?= tri_entete('nom', 'Produit', $tri, $direction) ?>
                        <?= tri_entete('categorie', 'Catégorie', $tri, $direction) ?>
                        <?= tri_entete('prix_vente', 'Prix de vente', $tri, $direction, 'text-end') ?>
                        <?= tri_entete('quantite', 'Stock', $tri, $direction, 'text-center') ?>
                        <th>État</th>
                        <?php if ($staff): ?>
                            <th>Statut</th>
                        <?php endif; ?>
                        <th class="table-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produits as $produit): ?>
                        <tr>
                            <td><code><?= e($produit->reference) ?></code></td>
                            <td>
                                <a href="/produits/<?= $produit->id ?>" class="text-decoration-none fw-semibold">
                                    <?= e($produit->nom) ?>
                                </a>
                                <?php if ($produit->fournisseurNom !== null): ?>
                                    <div class="small text-muted"><?= e($produit->fournisseurNom) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= e($produit->categorieNom ?? '—') ?></td>
                            <td class="text-end"><?= money($produit->prixVente) ?></td>
                            <td class="text-center"><?= qte($produit->quantiteDisponible) ?> <?= e($produit->unite) ?></td>
                            <td><?= badge_etat_stock($produit->etatStock) ?></td>
                            <?php if ($staff): ?>
                                <td><?= badge_actif($produit->actif) ?></td>
                            <?php endif; ?>
                            <td class="table-actions">
                                <a href="/produits/<?= $produit->id ?>" class="btn btn-sm btn-outline-secondary"
                                   data-bs-toggle="tooltip" title="Fiche">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <?php if ($staff): ?>
                                    <a href="/produits/<?= $produit->id ?>/modifier" class="btn btn-sm btn-outline-primary"
                                       data-bs-toggle="tooltip" title="Modifier">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="/mouvements/entree?produit=<?= $produit->id ?>" class="btn btn-sm btn-outline-success"
                                       data-bs-toggle="tooltip" title="Entrée de stock">
                                        <i class="bi bi-box-arrow-in-down"></i>
                                    </a>
                                    <a href="/mouvements/sortie?produit=<?= $produit->id ?>" class="btn btn-sm btn-outline-warning"
                                       data-bs-toggle="tooltip" title="Sortie de stock">
                                        <i class="bi bi-box-arrow-up"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php require __DIR__ . '/../partials/pagination.php'; ?>
<?php endif; ?>