<?php
/** @var App\Models\Utilisateur $utilisateur */
$errors = form_errors();
$estMoiMeme = auth_user()?->id === $utilisateur->id;
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <h2 class="h4 mb-1"><?= e($utilisateur->nom) ?></h2>
        <p class="text-muted mb-0"><?= badge_role($utilisateur->role) ?> <?= badge_actif($utilisateur->actif) ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="/utilisateurs" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Liste
        </a>
        <a href="/utilisateurs/<?= $utilisateur->id ?>/modifier" class="btn btn-primary">
            <i class="bi bi-pencil me-1"></i>Modifier
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Informations</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Identifiant</dt><dd class="col-sm-8">#<?= $utilisateur->id ?></dd>
                    <dt class="col-sm-4">Nom complet</dt><dd class="col-sm-8"><?= e($utilisateur->nom) ?></dd>
                    <dt class="col-sm-4">E-mail</dt><dd class="col-sm-8"><?= e($utilisateur->email) ?></dd>
                    <dt class="col-sm-4">Téléphone</dt><dd class="col-sm-8"><?= e($utilisateur->telephone ?? '—') ?></dd>
                    <dt class="col-sm-4">Adresse</dt><dd class="col-sm-8"><?= nl2br(e($utilisateur->adresse ?? '—')) ?></dd>
                    <dt class="col-sm-4">Créé le</dt><dd class="col-sm-8"><?= e($utilisateur->dateCreation) ?></dd>
                    <dt class="col-sm-4">Modifié le</dt><dd class="col-sm-8"><?= e($utilisateur->dateModification) ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Changer le mot de passe</div>
            <div class="card-body">
                <?php if (isset($errors['mot_de_passe']) || isset($errors['mot_de_passe_confirmation'])): ?>
                    <div class="alert alert-danger py-2 small">
                        <?= e($errors['mot_de_passe'] ?? $errors['mot_de_passe_confirmation'] ?? '') ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="/utilisateurs/<?= $utilisateur->id ?>/mot-de-passe" data-once>
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label for="mot_de_passe" class="form-label required">Nouveau mot de passe</label>
                        <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe"
                               minlength="8" required autocomplete="new-password">
                    </div>
                    <div class="mb-3">
                        <label for="mot_de_passe_confirmation" class="form-label required">Confirmation</label>
                        <input type="password" class="form-control" id="mot_de_passe_confirmation"
                               name="mot_de_passe_confirmation" minlength="8" required autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn btn-outline-primary w-100">
                        <i class="bi bi-key me-1"></i>Réinitialiser
                    </button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Statut du compte</div>
            <div class="card-body">
                <?php if ($estMoiMeme): ?>
                    <p class="text-muted small mb-0">Vous ne pouvez pas désactiver votre propre compte.</p>
                <?php else: ?>
                    <form method="post"
                          action="/utilisateurs/<?= $utilisateur->id ?>/statut"
                          data-confirm="<?= $utilisateur->actif
                              ? 'Désactiver ce compte ? L\'utilisateur ne pourra plus se connecter.'
                              : 'Réactiver ce compte ?' ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn w-100 <?= $utilisateur->actif ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                            <i class="bi <?= $utilisateur->actif ? 'bi-person-slash' : 'bi-person-check' ?> me-1"></i>
                            <?= $utilisateur->actif ? 'Désactiver le compte' : 'Activer le compte' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>