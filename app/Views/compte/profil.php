<?php $u=$utilisateur; ?>
<h2 class="h4 mb-3">Mon profil</h2>
<div class="card border-0 shadow-sm"><div class="card-body">
<div class="d-flex align-items-center gap-3 mb-4"><span class="app-avatar fs-4"><?= e($u->initiales()) ?></span><div><h3 class="h5 mb-1"><?= e($u->nom) ?></h3><span class="badge text-bg-secondary"><?= e($u->libelleRole()) ?></span></div></div>
<dl class="row mb-0"><dt class="col-sm-4">Adresse e-mail</dt><dd class="col-sm-8"><?= e($u->email) ?></dd><dt class="col-sm-4">Téléphone</dt><dd class="col-sm-8"><?= e($u->telephone ?: 'Non renseigné') ?></dd><dt class="col-sm-4">Adresse</dt><dd class="col-sm-8"><?= e($u->adresse ?: 'Non renseignée') ?></dd><dt class="col-sm-4">Compte créé le</dt><dd class="col-sm-8"><?= e($u->dateCreation) ?></dd></dl>
</div></div>
