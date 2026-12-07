<?php
/** @var App\Models\Produit $produit */
/** @var array<int, App\Models\Categorie> $categories */
/** @var array<int, App\Models\Fournisseur> $fournisseurs */
/** @var array<string, string> $unites */
$errors = form_errors();
$reference = (string) old('reference', $produit->reference);
$nom = (string) old('nom', $produit->nom);
$categorieId = (string) old('categorie_id', (string) $produit->categorieId);
$fournisseurId = (string) old('fournisseur_id', $produit->fournisseurId !== null ? (string) $produit->fournisseurId : '');
$description = (string) old('description', $produit->description ?? '');
$prixAchat = (string) old('prix_achat', (string) $produit->prixAchat);
$prixVente = (string) old('prix_vente', (string) $produit->prixVente);
$unite = (string) old('unite', $produit->unite);
$seuil = (string) old('seuil_alerte', (string) $produit->seuilAlerte);
$actif = (string) old('actif', $produit->actif ? '1' : '0');

$categoriesDisponibles = $categories;
if (!$produit->estSupprime()) {
    $dejaPresente = false;
    foreach ($categoriesDisponibles as $categorie) {
        if ($categorie->id === $produit->categorieId) {
            $dejaPresente = true;
            break;
        }
    }
    if (!$dejaPresente) {
        $categoriesDisponibles[] = new App\Models\Categorie(
            $produit->categorieId,
            $produit->categorieNom ?? 'Catégorie actuelle',
            null,
            false,
            null,
            '',
            ''
        );
    }
}
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 mb-0">Modifier « <?= e($produit->nom) ?> »</h2>
    <a href="/produits/<?= $produit->id ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Retour
    </a>
</div>

<?php if (isset($errors['general'])): ?>
    <div class="alert alert-danger"><?= e($errors['general']) ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="post" action="/produits/<?= $produit->id ?>" data-once novalidate>
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="reference" class="form-label required">Référence (SKU)</label>
                    <input type="text" class="form-control text-uppercase <?= isset($errors['reference']) ? 'is-invalid' : '' ?>"
                           id="reference" name="reference" value="<?= e($reference) ?>" required autofocus>
                    <div class="invalid-feedback"><?= e($errors['reference'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-8">
                    <label for="nom" class="form-label required">Nom du produit</label>
                    <input type="text" class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>"
                           id="nom" name="nom" value="<?= e($nom) ?>" required>
                    <div class="invalid-feedback"><?= e($errors['nom'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="categorie_id" class="form-label required">Catégorie</label>
                    <select class="form-select <?= isset($errors['categorie_id']) ? 'is-invalid' : '' ?>"
                            id="categorie_id" name="categorie_id" required>
                        <option value="">— Choisir —</option>
                        <?php foreach ($categoriesDisponibles as $categorie): ?>
                            <option value="<?= $categorie->id ?>" <?= $categorieId === (string) $categorie->id ? 'selected' : '' ?>>
                                <?= e($categorie->nom) ?><?= !$categorie->actif ? ' (inactive)' : '' ?>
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
                            <option value="<?= $fournisseur->id ?>" <?= $fournisseurId === (string) $fournisseur->id ? 'selected' : '' ?>>
                                <?= e($fournisseur->nom) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['fournisseur_id'] ?? '') ?></div>
                </div>

                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                              id="description" name="description" rows="2"><?= e($description) ?></textarea>
                    <div class="invalid-feedback"><?= e($errors['description'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-4">
                    <label for="prix_achat" class="form-label required">Prix d'achat (Ar)</label>
                    <input type="number" min="0" step="1" class="form-control <?= isset($errors['prix_achat']) ? 'is-invalid' : '' ?>"
                           id="prix_achat" name="prix_achat" value="<?= e($prixAchat) ?>" required>
                    <div class="invalid-feedback"><?= e($errors['prix_achat'] ?? '') ?></div>
                </div>

                <div class="col-12 col-md-4">
                    <label for="prix_vente" class="form-label required">Prix de vente (Ar)</label>
                    <input type="number" min="0" step="1" class="form-control <?= isset($errors['prix_vente']) ? 'is-invalid' : '' ?>"
                           id="prix_vente" name="prix_vente" value="<?= e($prixVente) ?>" required>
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
                           id="seuil_alerte" name="seuil_alerte" value="<?= e($seuil) ?>" required>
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

            <div class="alert alert-secondary mt-4 mb-0 py-2 small">
                Stock actuel : <strong><?= qte($produit->quantiteDisponible) ?> <?= e($produit->unite) ?></strong>
                (<?= badge_etat_stock($produit->etatStock) ?>).
                Le stock se modifie uniquement par les mouvements.
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="/produits/<?= $produit->id ?>" class="btn btn-outline-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>