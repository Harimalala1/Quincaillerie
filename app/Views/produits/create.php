<?php
/** @var array<int, App\Models\Categorie> $categories */
/** @var array<int, App\Models\Fournisseur> $fournisseurs */
/** @var array<string, string> $unites */
$errors = form_errors();
$unite = (string) old('unite', 'piece');
$actif = (string) old('actif', '1');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 mb-0">Nouveau produit</h2>
    <a href="/produits" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Retour
    </a>
</div>

<?php if ($categories === []): ?>
    <div class="alert alert-warning">
        Aucune catégorie active. <a href="/categories/nouvelle" class="alert-link">Créez une catégorie</a> avant d'ajouter un produit.
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="post" action="/produits" data-once novalidate>
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="reference" class="form-label required">Référence (SKU)</label>
                    <input type="text" class="form-control text-uppercase <?= isset($errors['reference']) ? 'is-invalid' : '' ?>"
                           id="reference" name="reference" value="<?= e(old('reference')) ?>" required autofocus>
                    <div class="form-text">Unique, ex. CIM-001.</div>
                    <div class="invalid-feedback"><?= e($errors['reference'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-8">
                    <label for="nom" class="form-label required">Nom du produit</label>
                    <input type="text" class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>"
                           id="nom" name="nom" value="<?= e(old('nom')) ?>" required>
                    <div class="invalid-feedback"><?= e($errors['nom'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="categorie_id" class="form-label required">Catégorie</label>
                    <select class="form-select <?= isset($errors['categorie_id']) ? 'is-invalid' : '' ?>"
                            id="categorie_id" name="categorie_id" required>
                        <option value="">— Choisir —</option>
                        <?php foreach ($categories as $categorie): ?>
                            <option value="<?= $categorie->id ?>" <?= (string) old('categorie_id') === (string) $categorie->id ? 'selected' : '' ?>>
                                <?= e($categorie->nom) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['categorie_id'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="fournisseur_id" class="form-label">Fournisseur</label>
                    <select class="form-select <?= isset($errors['fournisseur_id']) ? 'is-invalid' : '' ?>"
                            id="fournisseur_id" name="fournisseur_id">
                        <option value="">Aucun</option>
                        <?php foreach ($fournisseurs as $fournisseur): ?>
                            <option value="<?= $fournisseur->id ?>" <?= (string) old('fournisseur_id') === (string) $fournisseur->id ? 'selected' : '' ?>>
                                <?= e($fournisseur->nom) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['fournisseur_id'] ?? '') ?></div>
                </div>

                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                              id="description" name="description" rows="2"><?= e(old('description')) ?></textarea>
                    <div class="invalid-feedback"><?= e($errors['description'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-4">
                    <label for="prix_achat" class="form-label required">Prix d'achat (Ar)</label>
                    <input type="number" min="0" step="1" class="form-control <?= isset($errors['prix_achat']) ? 'is-invalid' : '' ?>"
                           id="prix_achat" name="prix_achat" value="<?= e(old('prix_achat', '0')) ?>" required>
                    <div class="invalid-feedback"><?= e($errors['prix_achat'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-4">
                    <label for="prix_vente" class="form-label required">Prix de vente (Ar)</label>
                    <input type="number" min="0" step="1" class="form-control <?= isset($errors['prix_vente']) ? 'is-invalid' : '' ?>"
                           id="prix_vente" name="prix_vente" value="<?= e(old('prix_vente', '0')) ?>" required>
                    <div class="invalid-feedback"><?= e($errors['prix_vente'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-4">
                    <label for="unite" class="form-label required">Unité</label>
                    <select class="form-select <?= isset($errors['unite']) ? 'is-invalid' : '' ?>"
                            id="unite" name="unite" required>
                        <?php foreach ($unites as $code => $libelle): ?>
                            <option value="<?= e($code) ?>" <?= $unite === $code ? 'selected' : '' ?>>
                                <?= e($libelle) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['unite'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-4">
                    <label for="seuil_alerte" class="form-label required">Seuil d'alerte</label>
                    <input type="number" min="0" step="0.01" class="form-control <?= isset($errors['seuil_alerte']) ? 'is-invalid' : '' ?>"
                           id="seuil_alerte" name="seuil_alerte" value="<?= e(old('seuil_alerte', '0')) ?>" required>
                    <div class="form-text">Alerte quand le stock est ≤ à cette valeur.</div>
                    <div class="invalid-feedback"><?= e($errors['seuil_alerte'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-4 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch"
                               id="actif" name="actif" value="1" <?= $actif === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="actif">Produit actif</label>
                    </div>
                </div>
            </div>

            <div class="alert alert-info d-flex gap-2 mt-4 mb-0 py-2">
                <i class="bi bi-info-circle"></i>
                <span class="small">Le stock n'est pas saisi ici : il sera initialisé via « Initialisation du stock », puis modifié par les entrées et sorties.</span>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="/produits" class="btn btn-outline-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary" <?= $categories === [] ? 'disabled' : '' ?>>
                    <i class="bi bi-check-lg me-1"></i>Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>