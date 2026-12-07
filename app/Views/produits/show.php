<?php
/** @var App\Models\Produit $produit */
$staff = auth_user()?->estStaff() ?? false;
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2 mb-3">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h2 class="h4 mb-0"><?= e($produit->nom) ?></h2>
            <?= badge_actif($produit->actif) ?>
            <?= badge_etat_stock($produit->etatStock) ?>
        </div>
        <p class="text-muted mb-0">
            Référence <code><?= e($produit->reference) ?></code>
            · <?= e($produit->categorieNom ?? '—') ?>
            <?php if ($produit->fournisseurNom !== null): ?>
                · <?= e($produit->fournisseurNom) ?>
            <?php endif; ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="/produits" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Catalogue
        </a>
        <?php if ($staff): ?>
            <a href="/produits/<?= $produit->id ?>/modifier" class="btn btn-primary">
                <i class="bi bi-pencil me-1"></i>Modifier
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Informations</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Référence</dt><dd class="col-sm-8"><code><?= e($produit->reference) ?></code></dd>
                    <dt class="col-sm-4">Catégorie</dt><dd class="col-sm-8"><?= e($produit->categorieNom ?? '—') ?></dd>
                    <dt class="col-sm-4">Fournisseur</dt><dd class="col-sm-8">
                        <?php if ($produit->fournisseurId !== null): ?>
                            <a href="/fournisseurs/<?= $produit->fournisseurId ?>" class="text-decoration-none">
                                <?= e($produit->fournisseurNom ?? '—') ?>
                            </a>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </dd>
                    <dt class="col-sm-4">Prix d'achat</dt><dd class="col-sm-8"><?= money($produit->prixAchat) ?></dd>
                    <dt class="col-sm-4">Prix de vente</dt><dd class="col-sm-8"><?= money($produit->prixVente) ?></dd>
                    <dt class="col-sm-4">Marge unitaire</dt><dd class="col-sm-8"><?= money($produit->marge()) ?></dd>
                    <dt class="col-sm-4">Unité</dt><dd class="col-sm-8"><?= e($produit->libelleUnite()) ?></dd>
                    <dt class="col-sm-4">Seuil d'alerte</dt><dd class="col-sm-8"><?= qte($produit->seuilAlerte) ?> <?= e($produit->unite) ?></dd>
                    <dt class="col-sm-4">Description</dt><dd class="col-sm-8"><?= nl2br(e($produit->description ?? '—')) ?></dd>
                    <dt class="col-sm-4">Créé le</dt><dd class="col-sm-8"><?= e($produit->dateCreation) ?></dd>
                    <dt class="col-sm-4">Modifié le</dt><dd class="col-sm-8"><?= e($produit->dateModification) ?></dd>
                </dl>
            </div>
        </div>

        <?php if ($staff): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Gestion du produit</div>
                <div class="card-body d-flex flex-wrap gap-2">
                    <a href="/mouvements/entree?produit=<?= $produit->id ?>" class="btn btn-outline-success">
                        <i class="bi bi-box-arrow-in-down me-1"></i>Entrée de stock
                    </a>
                    <a href="/mouvements/sortie?produit=<?= $produit->id ?>" class="btn btn-outline-warning">
                        <i class="bi bi-box-arrow-up me-1"></i>Sortie de stock
                    </a>
                    <a href="/mouvements?produit=<?= $produit->id ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-clock-history me-1"></i>Historique
                    </a>

                    <form method="post" action="/produits/<?= $produit->id ?>/statut" class="d-inline"
                          data-confirm="<?= $produit->actif ? 'Désactiver ce produit ?' : 'Réactiver ce produit ?' ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-secondary">
                            <i class="bi <?= $produit->actif ? 'bi-pause' : 'bi-play' ?> me-1"></i>
                            <?= $produit->actif ? 'Désactiver' : 'Activer' ?>
                        </button>
                    </form>

                    <form method="post" action="/produits/<?= $produit->id ?>/supprimer" class="d-inline"
                          data-confirm="Supprimer ce produit ? Il sera placé dans la corbeille ; son historique est conservé.">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-trash3 me-1"></i>Supprimer
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center">
                <p class="text-muted text-uppercase small mb-1">Stock disponible</p>
                <p class="display-5 fw-bold mb-1"><?= qte($produit->quantiteDisponible) ?></p>
                <p class="text-muted mb-3"><?= e($produit->libelleUnite()) ?></p>
                <?= badge_etat_stock($produit->etatStock) ?>

                <hr>

                <p class="small text-muted mb-1">Seuil d'alerte</p>
                <p class="mb-0 fw-semibold"><?= qte($produit->seuilAlerte) ?> <?= e($produit->unite) ?></p>
            </div>
        </div>
    </div>
</div>