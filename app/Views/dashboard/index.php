<?php
/** @var array<string, int|float> $statistiques */
/** @var array<int, array<string, mixed>> $alertes */
/** @var array<int, array<string, mixed>> $mouvements */
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h2 class="h4 mb-1">Tableau de bord</h2><p class="text-muted mb-0">Vue d'ensemble de votre activité.</p></div>
</div>
<div class="row g-3 mb-4">
    <?php foreach ([['produits','Produits actifs','box-seam','primary'],['stock_total','Articles en stock','boxes','success'],['alertes','Alertes stock','exclamation-triangle','warning'],['commandes_attente','Commandes à traiter','cart-check','info']] as [$key,$label,$icon,$color]): ?>
        <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm h-100"><div class="card-body d-flex justify-content-between align-items-center"><div><div class="text-muted small"><?= e($label) ?></div><div class="fs-3 fw-bold"><?= e((string) $statistiques[$key]) ?></div></div><i class="bi bi-<?= e($icon) ?> fs-2 text-<?= e($color) ?>"></i></div></div></div>
    <?php endforeach; ?>
</div>
<div class="row g-4">
    <div class="col-12 col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Alertes de stock</div><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0"><tbody><?php if (!$alertes): ?><tr><td class="text-muted p-3">Aucune alerte.</td></tr><?php else: foreach ($alertes as $alerte): ?><tr><td><?= e($alerte['nom']) ?><small class="d-block text-muted"><?= e($alerte['reference']) ?></small></td><td class="text-end"><span class="badge text-bg-warning"><?= e((string) $alerte['stock']) ?> <?= e($alerte['unite']) ?></span></td></tr><?php endforeach; endif; ?></tbody></table></div></div></div></div>
    <div class="col-12 col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Derniers mouvements</div><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0"><tbody><?php if (!$mouvements): ?><tr><td class="text-muted p-3">Aucun mouvement enregistré.</td></tr><?php else: foreach ($mouvements as $mouvement): ?><tr><td><?= e($mouvement['nom']) ?><small class="d-block text-muted"><?= e($mouvement['type_mouvement']) ?></small></td><td class="text-end fw-semibold"><?= e((string) $mouvement['quantite']) ?></td></tr><?php endforeach; endif; ?></tbody></table></div></div></div></div>
</div>
