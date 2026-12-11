<?php
/** @var array<int, App\Models\Utilisateur> $utilisateurs */
/** @var App\Core\Paginator $paginator */
/** @var array{q: string, role: string, actif: string} $filtres */
/** @var string $tri */
/** @var string $direction */
?>
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
    <div>
        <h2 class="h4 mb-1">Comptes utilisateurs</h2>
        <p class="text-muted mb-0">Gestion des accès et des rôles.</p>
    </div>
    <a href="/utilisateurs/nouveau" class="btn btn-primary">
        <i class="bi bi-person-plus me-1"></i>Nouveau compte
    </a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="/utilisateurs" class="row g-2 align-items-end" data-recherche-auto>
            <div class="col-12 col-md-5">
                <label for="q" class="form-label">Recherche</label>
                <input type="search" class="form-control" id="q" name="q"
                       value="<?= e($filtres['q']) ?>" placeholder="Nom, e-mail ou téléphone">
            </div>
            <div class="col-6 col-md-3">
                <label for="role" class="form-label">Rôle</label>
                <select class="form-select" id="role" name="role">
                    <option value="">Tous</option>
                    <option value="administrateur" <?= $filtres['role'] === 'administrateur' ? 'selected' : '' ?>>Administrateur</option>
                    <option value="gestionnaire" <?= $filtres['role'] === 'gestionnaire' ? 'selected' : '' ?>>Gestionnaire</option>
                    <option value="client" <?= $filtres['role'] === 'client' ? 'selected' : '' ?>>Client</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="actif" class="form-label">Statut</label>
                <select class="form-select" id="actif" name="actif">
                    <option value="">Tous</option>
                    <option value="1" <?= $filtres['actif'] === '1' ? 'selected' : '' ?>>Actif</option>
                    <option value="0" <?= $filtres['actif'] === '0' ? 'selected' : '' ?>>Inactif</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="bi bi-funnel me-1"></i>Filtrer
                </button>
                <a href="/utilisateurs" class="btn btn-outline-secondary" data-bs-toggle="tooltip" title="Réinitialiser">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<?php if ($utilisateurs === []): ?>
    <?php
    $message = 'Aucun utilisateur ne correspond aux critères.';
    $actionUrl = '/utilisateurs/nouveau';
    $actionLabel = 'Créer un compte';
    require __DIR__ . '/../partials/empty.php';
    ?>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <?= tri_entete('nom', 'Nom', $tri, $direction) ?>
                        <?= tri_entete('email', 'E-mail', $tri, $direction) ?>
                        <?= tri_entete('telephone', 'Téléphone', $tri, $direction) ?>
                        <?= tri_entete('role', 'Rôle', $tri, $direction) ?>
                        <?= tri_entete('actif', 'Statut', $tri, $direction) ?>
                        <?= tri_entete('date_creation', 'Créé le', $tri, $direction) ?>
                        <th class="table-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $compte): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($compte->nom) ?></td>
                            <td><?= e($compte->email) ?></td>
                            <td><?= e($compte->telephone ?? '—') ?></td>
                            <td><?= badge_role($compte->role) ?></td>
                            <td><?= badge_actif($compte->actif) ?></td>
                            <td><?= e(substr($compte->dateCreation, 0, 10)) ?></td>
                            <td class="table-actions">
                                <a href="/utilisateurs/<?= $compte->id ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="/utilisateurs/<?= $compte->id ?>/modifier" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php require __DIR__ . '/../partials/pagination.php'; ?>
<?php endif; ?>