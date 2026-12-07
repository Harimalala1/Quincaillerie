<?php
/** @var App\Models\Commande $commande */
/** @var array<int, App\Models\LigneCommande> $lignes */
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <h2 class="h4 mb-1">Commande <?= e($commande->reference) ?></h2>
        <p class="text-muted mb-0">
            <?= badge_statut_commande($commande->statut) ?>
            · <?= e($commande->clientNom ?? '—') ?>
            · <?= e(substr($commande->dateCreation, 0, 16)) ?>
        </p>
    </div>
    <a href="/traitement-commandes" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Liste
    </a>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Articles commandés</div>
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
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Commentaire du client</div>
                <div class="card-body"><?= nl2br(e($commande->commentaire)) ?></div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Livraison</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-5">Client</dt>
                    <dd class="col-7"><?= e($commande->clientNom ?? '—') ?></dd>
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

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Actions</div>
            <div class="card-body d-flex flex-column gap-2">
                <?php if ($commande->statut === 'en_attente'): ?>
                    <form method="post" action="/traitement-commandes/<?= $commande->id ?>/confirmer"
                          data-confirm="Confirmer cette commande ? Le stock ne sera pas encore déduit.">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check2-circle me-1"></i>Confirmer la commande
                        </button>
                    </form>
                <?php endif; ?>

                <?php if ($commande->statut === 'confirmee'): ?>
                    <form method="post" action="/traitement-commandes/<?= $commande->id ?>/livrer"
                          data-confirm="Livrer cette commande ? Les sorties de stock seront enregistrées définitivement.">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-truck me-1"></i>Marquer comme livrée
                        </button>
                    </form>
                <?php endif; ?>

                <?php if (in_array($commande->statut, ['en_attente', 'confirmee'], true)): ?>
                    <form method="post" action="/traitement-commandes/<?= $commande->id ?>/annuler"
                          data-confirm="Annuler cette commande ? Cette action est définitive.">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger w-100">
                            <i class="bi bi-x-circle me-1"></i>Annuler la commande
                        </button>
                    </form>
                <?php endif; ?>

                <?php if (in_array($commande->statut, ['livree', 'annulee'], true)): ?>
                    <p class="text-muted small mb-0 text-center">
                        Commande clôturée : aucune action disponible.
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <div class="alert alert-info mt-3 mb-0 small">
            <i class="bi bi-info-circle me-1"></i>
            La livraison vérifie le stock de chaque ligne et crée les sorties dans une transaction unique.
            En cas de stock insuffisant, rien n'est modifié.
        </div>
    </div>
</div>