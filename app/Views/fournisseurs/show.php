<?php
/** @var App\Models\Fournisseur $fournisseur */
/** @var array<int, array<string, mixed>> $produits */
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <h2 class="h4 mb-1"><?= e($fournisseur->nom) ?></h2>
        <p class="text-muted mb-0"><?= badge_actif($fournisseur->actif) ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="/fournisseurs" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Liste
        </a>
        <a href="/fournisseurs/<?= $fournisseur->id ?>/modifier" class="btn btn-primary">
            <i class="bi bi-pencil me-1"></i>Modifier
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Coordonnées</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Nom</dt><dd class="col-sm-8"><?= e($fournisseur->nom) ?></dd>
                    <dt class="col-sm-4">Téléphone</dt><dd class="col-sm-8"><?= e($fournisseur->telephone ?? '—') ?></dd>
                    <dt class="col-sm-4">E-mail</dt><dd class="col-sm-8"><?= e($fournisseur->email ?? '—') ?></dd>
                    <dt class="col-sm-4">Adresse</dt><dd class="col-sm-8"><?= nl2br(e($fournisseur->adresse ?? '—')) ?></dd>
                    <dt class="col-sm-4">Notes</dt><dd class="col-sm-8"><?= nl2br(e($fournisseur->description ?? '—')) ?></dd>
                    <dt class="col-sm-4">Créé le</dt><dd class="col-sm-8"><?= e($fournisseur->dateCreation) ?></dd>
                </dl>
            </div>
            <div class="card-footer bg-white">
                <form method="post" action="/fournisseurs/<?= $fournisseur->id ?>/statut"
                      data-confirm="<?= $fournisseur->actif
                          ? 'Désactiver ce fournisseur ?'
                          : 'Réactiver ce fournisseur ?' ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn w-100 <?= $fournisseur->actif ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                        <i class="bi <?= $fournisseur->actif ? 'bi-pause' : 'bi-play' ?> me-1"></i>
                        <?= $fournisseur->actif ? 'Désactiver' : 'Activer' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Produits associés</span>
                <span class="badge text-bg-light"><?= count($produits) ?></span>
            </div>

            <?php if ($produits === []): ?>
                <div class="card-body text-center text-muted py-4">
                    Aucun produit n'est associé à ce fournisseur.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Référence</th>
                                <th>Produit</th>
                                <th class="text-end">Prix</th>
                                <th class="text-center">Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($produits as $produit): ?>
                                <tr>
                                    <td><code><?= e($produit['reference']) ?></code></td>
                                    <td>
                                        <a href="/produits/<?= (int) $produit['id'] ?>" class="text-decoration-none">
                                            <?= e($produit['nom']) ?>
                                        </a>
                                    </td>
                                    <td class="text-end"><?= money($produit['prix_vente']) ?></td>
                                    <td class="text-center">
                                        <?= qte($produit['quantite_disponible']) ?>
                                        <?= badge_etat_stock((string) $produit['etat_stock']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>