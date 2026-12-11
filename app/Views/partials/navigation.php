<?php
/** @var App\Models\Utilisateur $utilisateur */
/** @var callable $estActif */
?>
<nav class="nav flex-column app-nav" aria-label="Navigation principale">

    <a class="nav-link <?= $estActif('/') ?>" href="/">
        <i class="bi bi-speedometer2"></i> Tableau de bord
    </a>

    <div class="app-nav-title">Catalogue</div>
    <a class="nav-link <?= $estActif('/produits') ?>" href="/produits">
        <i class="bi bi-box"></i> Produits
    </a>

    <?php if ($utilisateur->estStaff()): ?>
        <a class="nav-link <?= $estActif('/categories') ?>" href="/categories">
            <i class="bi bi-tags"></i> Catégories
        </a>
        <a class="nav-link <?= $estActif('/fournisseurs') ?>" href="/fournisseurs">
            <i class="bi bi-truck"></i> Fournisseurs
        </a>

        <div class="app-nav-title">Stock</div>
        <a class="nav-link <?= $estActif('/mouvements/entree') ?>" href="/mouvements/entree">
            <i class="bi bi-box-arrow-in-down"></i> Nouvelle entrée
        </a>
        <a class="nav-link <?= $estActif('/mouvements/sortie') ?>" href="/mouvements/sortie">
            <i class="bi bi-box-arrow-up"></i> Nouvelle sortie
        </a>
        <a class="nav-link <?= $estActif('/mouvements') ?>" href="/mouvements">
            <i class="bi bi-clock-history"></i> Historique
        </a>
        <a class="nav-link <?= $estActif('/mouvements/initialisation') ?>" href="/mouvements/initialisation">
            <i class="bi bi-flag"></i> Initialisation
        </a>

        <div class="app-nav-title">Ventes</div>
        <a class="nav-link <?= $estActif('/traitement-commandes') ?>" href="/traitement-commandes">
            <i class="bi bi-receipt"></i> Commandes à traiter
        </a>
        <a class="nav-link <?= $estActif('/historique-commandes') ?>" href="/historique-commandes">
            <i class="bi bi-clock-history"></i> Historique des commandes
        </a>
    <?php endif; ?>

    <?php if ($utilisateur->estClient()): ?>
        <div class="app-nav-title">Mes achats</div>
        <a class="nav-link <?= $estActif('/commandes/panier') ?>" href="/commandes/panier">
            <i class="bi bi-cart3"></i> Panier
        </a>
        <a class="nav-link <?= $estActif('/commandes') ?>" href="/commandes">
            <i class="bi bi-receipt"></i> Mes commandes
        </a>
    <?php endif; ?>

    <?php if ($utilisateur->estAdmin()): ?>
        <div class="app-nav-title">Administration</div>
        <a class="nav-link <?= $estActif('/utilisateurs') ?>" href="/utilisateurs">
            <i class="bi bi-people"></i> Utilisateurs
        </a>
        <a class="nav-link <?= $estActif('/corbeille') ?>" href="/corbeille">
            <i class="bi bi-trash3"></i> Corbeille
        </a>
        <a class="nav-link <?= $estActif('/journal') ?>" href="/journal">
            <i class="bi bi-journal-text"></i> Journal d'audit
        </a>
    <?php endif; ?>

    <div class="app-nav-title">Mon compte</div>
    <a class="nav-link <?= $estActif('/profil') ?>" href="/profil">
        <i class="bi bi-person-circle"></i> Profil
    </a>
    <a class="nav-link <?= $estActif('/parametres') ?>" href="/parametres">
        <i class="bi bi-sliders"></i> Paramètres
    </a>
</nav>