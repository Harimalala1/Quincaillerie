
<?php
/** @var array<int, array<string, mixed>> $historiques */
/** @var App\Core\Paginator $paginator */
/** @var array<string, mixed> $filtres */
/** @var array<int, array<string, mixed>> $utilisateurs */

$statuts = [
    'brouillon' => 'Brouillon',
    'en_attente' => 'En attente',
    'confirmee' => 'Confirmée',
    'annulee' => 'Annulée',
    'livree' => 'Livrée',
];

$couleursStatuts = [
    'brouillon' => 'secondary',
    'en_attente' => 'warning',
    'confirmee' => 'primary',
    'annulee' => 'danger',
    'livree' => 'success',
];
?>

<div class="mb-3">
    <h2 class="h4 mb-1">Historique des commandes</h2>
    <p class="text-muted mb-0">
        Consultez les changements de statut effectués sur les commandes.
    </p>
</div>

<!-- Filtres -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form class="row g-3 align-items-end" method="get">

            <div class="col-md-4">
                <label for="reference" class="form-label">
                    Référence de commande
                </label>
                <input
                    type="search"
                    class="form-control"
                    id="reference"
                    name="reference"
                    value="<?= e($filtres['reference']) ?>"
                    placeholder="Ex. CMD-2026-001"
                >
            </div>

            <div class="col-md-4">
                <label for="utilisateur_id" class="form-label">
                    Utilisateur
                </label>
                <select
                    class="form-select"
                    id="utilisateur_id"
                    name="utilisateur_id"
                >
                    <option value="">Tous les utilisateurs</option>

                    <?php foreach ($utilisateurs as $utilisateur): ?>
                        <option
                            value="<?= e((string) $utilisateur['id']) ?>"
                            <?= (string) ($filtres['utilisateur_id'] ?? '') === (string) $utilisateur['id'] ? 'selected' : '' ?>
                        >
                            <?= e($utilisateur['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label for="ancien_statut" class="form-label">
                    Ancien statut
                </label>
                <select
                    class="form-select"
                    id="ancien_statut"
                    name="ancien_statut"
                >
                    <option value="">Tous les anciens statuts</option>

                    <?php foreach ($statuts as $valeur => $libelle): ?>
                        <option
                            value="<?= e($valeur) ?>"
                            <?= $filtres['ancien_statut'] === $valeur ? 'selected' : '' ?>
                        >
                            <?= e($libelle) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label for="nouveau_statut" class="form-label">
                    Nouveau statut
                </label>
                <select
                    class="form-select"
                    id="nouveau_statut"
                    name="nouveau_statut"
                >
                    <option value="">Tous les nouveaux statuts</option>

                    <?php foreach ($statuts as $valeur => $libelle): ?>
                        <option
                            value="<?= e($valeur) ?>"
                            <?= $filtres['nouveau_statut'] === $valeur ? 'selected' : '' ?>
                        >
                            <?= e($libelle) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label for="date_debut" class="form-label">
                    Date de début
                </label>
                <input
                    type="date"
                    class="form-control"
                    id="date_debut"
                    name="date_debut"
                    value="<?= e($filtres['date_debut'] ?? '') ?>"
                >
            </div>

            <div class="col-md-4">
                <label for="date_fin" class="form-label">
                    Date de fin
                </label>
                <input
                    type="date"
                    class="form-control"
                    id="date_fin"
                    name="date_fin"
                    value="<?= e($filtres['date_fin'] ?? '') ?>"
                >
            </div>

            <div class="col-12 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search me-1"></i>
                    Filtrer
                </button>

                <a
                    class="btn btn-outline-secondary"
                    href="/historique-commandes"
                >
                    Réinitialiser
                </a>
            </div>

        </form>
    </div>
</div>

<!-- Tableau -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">

            <thead>
                <tr>
                    <th>Date</th>
                    <th>Commande</th>
                    <th>Ancien statut</th>
                    <th>Nouveau statut</th>
                    <th>Utilisateur</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!$historiques): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            <i class="bi bi-clock-history fs-3 d-block mb-2"></i>
                            Aucun historique trouvé.
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($historiques as $h): ?>
                        <?php
                        $ancien = $h['ancien_statut'];
                        $nouveau = $h['nouveau_statut'];
                        ?>

                        <tr>
                            <td class="text-nowrap">
                                <?= e((string) $h['date_creation']) ?>
                            </td>

                            <td>
                                <span class="fw-semibold">
                                    <?= e($h['reference_commande']) ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($ancien === null): ?>
                                    <span class="text-muted small">
                                        Création
                                    </span>
                                <?php else: ?>
                                    <span class="badge text-bg-<?= e($couleursStatuts[$ancien] ?? 'secondary') ?>">
                                        <?= e($statuts[$ancien] ?? $ancien) ?>
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge text-bg-<?= e($couleursStatuts[$nouveau] ?? 'secondary') ?>">
                                    <?= e($statuts[$nouveau] ?? $nouveau) ?>
                                </span>
                            </td>

                            <td>
                                <?= e($h['utilisateur_nom']) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>
            </tbody>

        </table>
    </div>

    <div class="card-footer bg-white">
        <?php require __DIR__ . '/../partials/pagination.php'; ?>
    </div>
</div>
