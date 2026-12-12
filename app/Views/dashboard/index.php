<?php

/** @var array<string, int|float> $statistiques */
/** @var array<int, array<string, mixed>> $alertes */
/** @var array<int, array<string, mixed>> $commandes_en_retard */
/** @var int $nombre_commandes_en_retard */
/** @var array<int, array<string, mixed>> $mouvements */
/** @var string $periode */

$periodes = [
    'jour' => 'Aujourd’hui',
    'semaine' => '7 derniers jours',
    'mois' => 'Ce mois',
    'annee' => 'Cette année',
];

$cartes = [
    [
        'label' => 'Produits actifs',
        'valeur' => number_format((float) $statistiques['produits'], 0, ',', ' '),
        'icone' => 'box-seam',
        'couleur' => 'primary',
    ],
    [
        'label' => 'Quantité en stock',
        'valeur' => number_format((float) $statistiques['stock_total'], 2, ',', ' '),
        'icone' => 'boxes',
        'couleur' => 'success',
    ],
    [
        'label' => 'Produits en alerte',
        'valeur' => number_format((float) $statistiques['alertes'], 0, ',', ' '),
        'icone' => 'exclamation-triangle',
        'couleur' => 'warning',
    ],
    [
        'label' => 'Commandes en attente',
        'valeur' => number_format((float) $statistiques['commandes_attente'], 0, ',', ' '),
        'icone' => 'cart-check',
        'couleur' => 'info',
    ],
    [
        'label' => 'Commandes du jour',
        'valeur' => number_format((float) $statistiques['commandes_du_jour'], 0, ',', ' '),
        'icone' => 'cart-plus',
        'couleur' => 'primary',
    ],
    [
        'label' => 'Chiffre d’affaires',
        'valeur' => number_format((float) $statistiques['chiffre_affaires'], 0, ',', ' ') . ' Ar',
        'icone' => 'currency-exchange',
        'couleur' => 'success',
    ],
    [
        'label' => 'Valeur d’achat du stock',
        'valeur' => number_format((float) $statistiques['valeur_achat_stock'], 0, ',', ' ') . ' Ar',
        'icone' => 'wallet2',
        'couleur' => 'secondary',
    ],
    [
        'label' => 'Valeur commerciale du stock',
        'valeur' => number_format((float) $statistiques['valeur_vente_stock'], 0, ',', ' ') . ' Ar',
        'icone' => 'graph-up-arrow',
        'couleur' => 'success',
    ],
];

$nombreAlertesStock = (int) $statistiques['alertes'];
$nombreCommandesEnRetard = (int) $nombre_commandes_en_retard;

?>

<!-- EN-TÊTE ET FILTRE DE PÉRIODE -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1">Tableau de bord</h2>
        <p class="text-muted mb-0">
            Vue d’ensemble de votre activité.
        </p>
    </div>

    <form method="GET" class="d-flex align-items-center gap-2">
        <label for="periode" class="form-label mb-0 text-muted">
            Période :
        </label>

        <select
            name="periode"
            id="periode"
            class="form-select"
            onchange="this.form.submit()"
        >
            <?php foreach ($periodes as $valeur => $libelle): ?>
                <option
                    value="<?= e($valeur) ?>"
                    <?= $periode === $valeur ? 'selected' : '' ?>
                >
                    <?= e($libelle) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<!-- INDICATEURS -->
<div class="row g-3 mb-4">

    <?php foreach ($cartes as $carte): ?>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex justify-content-between align-items-center">

                    <div class="overflow-hidden">
                        <div class="text-muted small mb-2">
                            <?= e($carte['label']) ?>
                        </div>

                        <div class="fs-4 fw-bold text-dark text-break">
                            <?= e($carte['valeur']) ?>
                        </div>
                    </div>

                    <div class="ms-2">
                        <i class="bi bi-<?= e($carte['icone']) ?> fs-2 text-<?= e($carte['couleur']) ?>"></i>
                    </div>

                </div>
            </div>
        </div>

    <?php endforeach; ?>

</div>

<!-- ALERTES DU TABLEAU DE BORD -->
<div class="row g-3 mb-4">

    <!-- ALERTE STOCK -->
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">

                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h3 class="h6 fw-semibold mb-2">
                            <i class="bi bi-exclamation-triangle text-warning me-2"></i>
                            Alertes de stock
                        </h3>

                        <p class="text-muted small mb-2">
                            Produits en rupture ou dont le stock est faible.
                        </p>
                    </div>

                    <span class="badge text-bg-warning fs-6">
                        <?= $nombreAlertesStock ?>
                    </span>
                </div>

                <?php if ($nombreAlertesStock > 0): ?>

                    <div class="d-flex flex-wrap gap-2 mt-2">

                        <a href="/produits?etat=rupture"
                           class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-x-circle me-1"></i>
                            Voir les ruptures
                        </a>

                        <a href="/produits?etat=stock_faible"
                           class="btn btn-sm btn-outline-warning">
                            <i class="bi bi-exclamation-circle me-1"></i>
                            Voir les stocks faibles
                        </a>

                    </div>

                <?php else: ?>

                    <p class="text-success small mb-0">
                        <i class="bi bi-check-circle me-1"></i>
                        Aucun produit en alerte.
                    </p>

                <?php endif; ?>

            </div>
        </div>
    </div>

    <!-- ALERTE COMMANDES EN RETARD -->
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">

                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h3 class="h6 fw-semibold mb-2">
                            <i class="bi bi-clock-history text-danger me-2"></i>
                            Commandes en retard
                        </h3>

                        <p class="text-muted small mb-2">
                            Commandes en attente ou confirmées depuis au moins 7 jours.
                        </p>
                    </div>

                    <span class="badge text-bg-danger fs-6">
                        <?= $nombreCommandesEnRetard ?>
                    </span>
                </div>

                <?php if ($nombreCommandesEnRetard > 0): ?>

                    <a href="/traitement-commandes?retard=1"
                       class="btn btn-sm btn-outline-danger mt-2">
                        <i class="bi bi-list-ul me-1"></i>
                        Consulter les commandes en retard
                    </a>

                <?php else: ?>

                    <p class="text-success small mb-0">
                        <i class="bi bi-check-circle me-1"></i>
                        Aucune commande en retard.
                    </p>

                <?php endif; ?>

            </div>
        </div>
    </div>

</div>

<!-- TABLEAUX : STOCK, COMMANDES ET MOUVEMENTS -->
<div class="row g-4">

    <!-- PRODUITS EN ALERTE -->
    <div class="col-12 col-xl-6">
        <div class="card border-0 shadow-sm h-100">

            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h3 class="h6 fw-semibold mb-0">
                    <i class="bi bi-exclamation-triangle text-warning me-2"></i>
                    Produits en rupture ou en stock faible
                </h3>

                <span class="badge text-bg-warning">
                    <?= $nombreAlertesStock ?>
                </span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>Produit</th>
                                <th>Référence</th>
                                <th>Stock</th>
                                <th>Seuil</th>
                                <th>État</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($alertes)): ?>

                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="bi bi-check-circle text-success fs-4 d-block mb-2"></i>
                                        Aucun produit en alerte.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($alertes as $alerte): ?>

                                    <tr>
                                        <td class="fw-semibold">
                                            <?= e($alerte['nom']) ?>
                                        </td>

                                        <td class="text-muted small">
                                            <?= e($alerte['reference']) ?>
                                        </td>

                                        <td>
                                            <?= e((string) $alerte['stock']) ?>
                                            <?= e($alerte['unite']) ?>
                                        </td>

                                        <td>
                                            <?= e((string) $alerte['seuil_alerte']) ?>
                                        </td>

                                        <td>
                                            <?php if ($alerte['etat_stock'] === 'rupture'): ?>

                                                <span class="badge text-bg-danger">
                                                    <i class="bi bi-x-circle me-1"></i>
                                                    Rupture
                                                </span>

                                            <?php else: ?>

                                                <span class="badge text-bg-warning">
                                                    <i class="bi bi-exclamation-circle me-1"></i>
                                                    Stock faible
                                                </span>

                                            <?php endif; ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>
                    </table>

                </div>
            </div>

            <?php if ($nombreAlertesStock > count($alertes)): ?>
                <div class="card-footer bg-white text-center">
                    <small class="text-muted">
                        <?= count($alertes) ?> produits affichés sur
                        <?= $nombreAlertesStock ?>.
                    </small>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- COMMANDES EN RETARD -->
    <div class="col-12 col-xl-6">
        <div class="card border-0 shadow-sm h-100">

            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h3 class="h6 fw-semibold mb-0">
                    <i class="bi bi-clock-history text-danger me-2"></i>
                    Commandes en retard
                </h3>

                <span class="badge text-bg-danger">
                    <?= $nombreCommandesEnRetard ?>
                </span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>Référence</th>
                                <th>Statut</th>
                                <th>Date de création</th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($commandes_en_retard)): ?>

                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        <i class="bi bi-check-circle text-success fs-4 d-block mb-2"></i>
                                        Aucune commande en retard.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($commandes_en_retard as $commande): ?>

                                    <tr>
                                        <td class="fw-semibold">
                                            <?= e($commande['reference']) ?>
                                        </td>

                                        <td>
                                            <?php if ($commande['statut'] === 'en_attente'): ?>

                                                <span class="badge text-bg-warning">
                                                    En attente
                                                </span>

                                            <?php else: ?>

                                                <span class="badge text-bg-info">
                                                    Confirmée
                                                </span>

                                            <?php endif; ?>
                                        </td>

                                        <td class="text-muted small">
                                            <?php
                                            $timestamp = strtotime($commande['date_creation']);
                                            ?>

                                            <?= $timestamp !== false
                                                ? e(date('d/m/Y H:i', $timestamp))
                                                : e($commande['date_creation']) ?>
                                        </td>

                                        <td>
                                            <a
                                                href="/traitement-commandes/<?= (int) $commande['id'] ?>"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Consulter la commande"
                                                aria-label="Consulter la commande <?= e($commande['reference']) ?>"
                                            >
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>
                    </table>

                </div>
            </div>

            <?php if ($nombreCommandesEnRetard > count($commandes_en_retard)): ?>
                <div class="card-footer bg-white text-center">
                    <small class="text-muted">
                        <?= count($commandes_en_retard) ?> commandes affichées sur
                        <?= $nombreCommandesEnRetard ?>.
                    </small>
                </div>
            <?php endif; ?>

            <?php if ($nombreCommandesEnRetard > 0): ?>
                <div class="card-footer bg-white text-center">
                    <a href="/traitement-commandes?retard=1"
                       class="text-decoration-none small">
                        Voir toutes les commandes en retard
                        <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- MOUVEMENTS RECENTS -->
    <div class="col-12">
        <div class="card border-0 shadow-sm">

            <div class="card-header bg-white py-3">
                <h3 class="h6 fw-semibold mb-0">
                    <i class="bi bi-arrow-left-right text-primary me-2"></i>
                    Derniers mouvements de stock
                </h3>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>Produit</th>
                                <th>Type</th>
                                <th>Quantité</th>
                                <th>Date</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($mouvements)): ?>

                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        Aucun mouvement enregistré.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($mouvements as $mouvement): ?>

                                    <tr>
                                        <td>
                                            <div class="fw-semibold">
                                                <?= e($mouvement['nom']) ?>
                                            </div>

                                            <small class="text-muted">
                                                <?= e($mouvement['reference']) ?>
                                            </small>
                                        </td>

                                        <td>
                                            <?php
                                            $type = $mouvement['type_mouvement'];

                                            $couleur = match ($type) {
                                                'initialisation' => 'primary',
                                                'entree' => 'success',
                                                'sortie' => 'danger',
                                                default => 'secondary',
                                            };

                                            $libelle = match ($type) {
                                                'initialisation' => 'Initialisation',
                                                'entree' => 'Entrée',
                                                'sortie' => 'Sortie',
                                                default => $type,
                                            };
                                            ?>

                                            <span class="badge text-bg-<?= e($couleur) ?>">
                                                <?= e($libelle) ?>
                                            </span>
                                        </td>

                                        <td class="fw-semibold">
                                            <?= e((string) $mouvement['quantite']) ?>
                                            <?= e($mouvement['unite']) ?>
                                        </td>

                                        <td class="text-muted small">
                                            <?php
                                            $timestamp = strtotime($mouvement['date_mouvement']);
                                            ?>

                                            <?= $timestamp !== false
                                                ? e(date('d/m/Y H:i', $timestamp))
                                                : e($mouvement['date_mouvement']) ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>
                    </table>

                </div>
            </div>
        </div>
    </div>

</div>
