<?php
/** @var array{articles: array<int, array{produit: App\Models\Produit, quantite: float, montant: int}>, total: int} $panier */
/** @var array<int, App\Models\Produit> $produits */
$utilisateur = auth_user();
$errors = form_errors();
?>
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
    <div>
        <h2 class="h4 mb-1">Mon panier</h2>
        <p class="text-muted mb-0"><?= count($panier['articles']) ?> article(s)</p>
    </div>
    <div class="d-flex gap-2">
        <a href="/commandes" class="btn btn-outline-secondary">
            <i class="bi bi-receipt me-1"></i>Mes commandes
        </a>
        <?php if ($panier['articles'] !== []): ?>
            <form method="post" action="/commandes/panier/vider"
                  data-confirm="Vider entièrement le panier ?">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger">
                    <i class="bi bi-trash3 me-1"></i>Vider
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($panier['articles'] === []): ?>
    <?php
    $message = 'Votre panier est vide. Ajoutez un produit ci-dessous pour commencer.';
    require __DIR__ . '/../partials/empty.php';
    ?>
<?php else: ?>
    <div class="card border-0 shadow-sm mb-3">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th class="text-end">Prix unitaire</th>
                        <th class="text-center" style="width: 220px;">Quantité</th>
                        <th class="text-end">Montant</th>
                        <th class="table-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($panier['articles'] as $article): ?>
                        <?php $produit = $article['produit']; ?>
                        <tr>
                            <td>
                                <a href="/produits/<?= $produit->id ?>" class="text-decoration-none fw-semibold">
                                    <?= e($produit->nom) ?>
                                </a>
                                <div class="small text-muted">
                                    <code><?= e($produit->reference) ?></code> ·
                                    stock : <?= qte($produit->quantiteDisponible) ?> <?= e($produit->unite) ?>
                                </div>
                            </td>
                            <td class="text-end"><?= money($produit->prixVente) ?></td>
                            <td>
                                <form method="post" action="/commandes/panier/modifier" class="d-flex gap-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="produit_id" value="<?= $produit->id ?>">
                                    <input type="number" name="quantite" class="form-control form-control-sm"
                                           min="0.01" step="0.01" max="<?= e((string) $produit->quantiteDisponible) ?>"
                                           value="<?= qte($article['quantite']) ?>" required>
                                    <button type="submit" class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip" title="Mettre à jour">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </button>
                                </form>
                            </td>
                            <td class="text-end fw-semibold"><?= money($article['montant']) ?></td>
                            <td class="table-actions">
                                <form method="post" action="/commandes/panier/retirer" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="produit_id" value="<?= $produit->id ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" data-bs-toggle="tooltip" title="Retirer">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end">Total</th>
                        <th class="text-end fs-5"><?= money($panier['total']) ?></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Ajouter un produit</div>
            <div class="card-body">
                <form method="post" action="/commandes/panier/ajouter" class="row g-2">
                    <?= csrf_field() ?>
                    <div class="col-12">
                        <label for="produit_id" class="form-label">Produit</label>
                        <select class="form-select" id="produit_id" name="produit_id" required>
                            <option value="">— Choisir —</option>
                            <?php foreach ($produits as $produit): ?>
                                <option value="<?= $produit->id ?>">
                                    <?= e($produit->reference) ?> — <?= e($produit->nom) ?>
                                    (<?= money($produit->prixVente) ?>, stock <?= qte($produit->quantiteDisponible) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label for="quantite" class="form-label">Quantité</label>
                        <input type="number" class="form-control" id="quantite" name="quantite"
                               min="0.01" step="0.01" value="1" required>
                    </div>
                    <div class="col-6 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-cart-plus me-1"></i>Ajouter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Valider la commande</div>
            <div class="card-body">
                <form method="post" action="/commandes/panier/valider" data-once>
                    <?= csrf_field() ?>

                    <div class="mb-2">
                        <label for="telephone_contact" class="form-label">Téléphone de contact</label>
                        <input type="text" class="form-control" id="telephone_contact" name="telephone_contact"
                               value="<?= e(old('telephone_contact', $utilisateur?->telephone ?? '')) ?>">
                    </div>

                    <div class="mb-2">
                        <label for="adresse_livraison" class="form-label">Adresse de livraison</label>
                        <textarea class="form-control" id="adresse_livraison" name="adresse_livraison" rows="2"><?= e(old('adresse_livraison', $utilisateur?->adresse ?? '')) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="commentaire" class="form-label">Commentaire</label>
                        <textarea class="form-control" id="commentaire" name="commentaire" rows="2"
                                  placeholder="Instructions particulières…"><?= e(old('commentaire')) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-success w-100"
                            <?= $panier['articles'] === [] ? 'disabled' : '' ?>>
                        <i class="bi bi-check2-circle me-1"></i>Valider la commande
                    </button>
                    <p class="form-text mb-0 mt-2">
                        Le stock sera déduit uniquement à la livraison, après validation par l'équipe.
                    </p>
                </form>
            </div>
        </div>
    </div>
</div>