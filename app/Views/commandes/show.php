<?php
/** @var App\Models\Commande $commande */
/** @var array<int, App\Models\LigneCommande> $lignes */
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <h2 class="h4 mb-1">Commande <?= e($commande->reference) ?></h2>
        <p class="text-muted mb-0">
            <?= badge_statut_commande($commande->statut) ?>
            · créée le <?= e(substr($commande->dateCreation, 0, 16)) ?>
        </p>
    </div>
    <!-- <a href="/commandes" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Mes commandes
    </a> -->
</div>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Articles</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th class="text-end">Prix unitaire</th>
                            <th class="text-center">Quantité</th>
                            <th class="text-end">Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lignes as $ligne): ?>
                            <tr>
                                <td>
                                    <a href="/produits/<?= $ligne->produitId ?>" class="text-decoration-none fw-semibold">
                                        <?= e($ligne->nomProduit) ?>
                                    </a>
                                    <?php if ($ligne->produitReference !== null): ?>
                                        <div class="small text-muted"><code><?= e($ligne->produitReference) ?></code></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end"><?= money($ligne->prixUnitaire) ?></td>
                                <td class="text-center"><?= qte($ligne->quantite) ?> <?= e($ligne->unite ?? '') ?></td>
                                <td class="text-end fw-semibold"><?= money($ligne->montantLigne) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Total</th>
                            <th class="text-end fs-5"><?= money($commande->montantTotal) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <?php if ($commande->commentaire !== null): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold">Commentaire</div>
                <div class="card-body"><?= nl2br(e($commande->commentaire)) ?></div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Livraison</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-5">Téléphone</dt>
                    <dd class="col-7"><?= e($commande->telephoneContact ?? '—') ?></dd>
                    <dt class="col-5">Adresse</dt>
                    <dd class="col-7"><?= nl2br(e($commande->adresseLivraison ?? '—')) ?></dd>
                    <dt class="col-5">Traitée par</dt>
                    <dd class="col-7"><?= e($commande->traiteeParNom ?? '—') ?></dd>
                    <?php if ($commande->dateTraitement !== null): ?>
                        <dt class="col-5">Traitée le</dt>
                        <dd class="col-7"><?= e($commande->dateTraitement) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>

        <?php if ($commande->peutEtreAnnuleeParClient()): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form method="post" action="/commandes/<?= $commande->id ?>/annuler"
                          data-confirm="Annuler définitivement cette commande ?">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger w-100">
                            <i class="bi bi-x-circle me-1"></i>Annuler la commande
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>