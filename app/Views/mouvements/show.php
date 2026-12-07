<?php
/** @var App\Models\MouvementStock $mouvement */
$badgeType = match ($mouvement->typeMouvement) {
    'initialisation' => '<span class="badge text-bg-primary">Initialisation</span>',
    'entree' => '<span class="badge text-bg-success">Entrée</span>',
    default => '<span class="badge text-bg-warning">Sortie</span>',
};
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="h4 mb-1">Mouvement #<?= $mouvement->id ?></h2>
        <p class="text-muted mb-0"><?= $badgeType ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="/mouvements" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Historique
        </a>
        <a href="/produits/<?= $mouvement->produitId ?>" class="btn btn-outline-primary">
            <i class="bi bi-box me-1"></i>Fiche produit
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Produit</dt>
            <dd class="col-sm-9">
                <a href="/produits/<?= $mouvement->produitId ?>" class="text-decoration-none">
                    <?= e($mouvement->produitNom ?? '—') ?>
                </a>
                <code class="ms-1"><?= e($mouvement->produitReference ?? '') ?></code>
            </dd>

            <dt class="col-sm-3">Type</dt>
            <dd class="col-sm-9"><?= $badgeType ?></dd>

            <dt class="col-sm-3">Quantité</dt>
            <dd class="col-sm-9 fw-semibold <?= $mouvement->estSortie() ? 'text-danger' : 'text-success' ?>">
                <?= $mouvement->signe() ?> <?= qte($mouvement->quantite) ?> <?= e($mouvement->unite ?? '') ?>
            </dd>

            <dt class="col-sm-3">Coût unitaire</dt>
            <dd class="col-sm-9"><?= $mouvement->coutUnitaire !== null ? money($mouvement->coutUnitaire) : '—' ?></dd>

            <dt class="col-sm-3">Valeur totale</dt>
            <dd class="col-sm-9"><?= $mouvement->coutUnitaire !== null ? money($mouvement->valeurTotale()) : '—' ?></dd>

            <dt class="col-sm-3">Motif</dt>
            <dd class="col-sm-9"><?= e($mouvement->motif) ?></dd>

            <dt class="col-sm-3">Document</dt>
            <dd class="col-sm-9"><?= e($mouvement->referenceDocument ?? '—') ?></dd>

            <dt class="col-sm-3">Commande liée</dt>
            <dd class="col-sm-9">
                <?php if ($mouvement->commandeId !== null): ?>
                    <a href="/traitement-commandes/<?= $mouvement->commandeId ?>" class="text-decoration-none">
                        <?= e($mouvement->commandeReference ?? ('#' . $mouvement->commandeId)) ?>
                    </a>
                <?php else: ?>
                    —
                <?php endif; ?>
            </dd>

            <dt class="col-sm-3">Opérateur</dt>
            <dd class="col-sm-9"><?= e($mouvement->utilisateurNom ?? '—') ?></dd>

            <dt class="col-sm-3">Date du mouvement</dt>
            <dd class="col-sm-9"><?= e($mouvement->dateMouvement) ?></dd>

            <dt class="col-sm-3">Saisi le</dt>
            <dd class="col-sm-9"><?= e($mouvement->dateCreation) ?></dd>
        </dl>
    </div>
</div>

<div class="alert alert-secondary mt-3 mb-0 small">
    <i class="bi bi-lock me-1"></i>
    Un mouvement validé est immuable. Toute correction doit passer par un mouvement inverse (entrée compensatoire).
</div>