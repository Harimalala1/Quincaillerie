# StockEasy --- Plan de réalisation et TODO

## 1. Configuration retenue

-   [ok] PHP 8.2.
-   [ok] FlightPHP classique organisé selon une architecture MVC.
-   [ok] SQLite comme base de données.
-   [ok] HTML, CSS personnalisé et JavaScript pour l'interface.
-   [ ] Chart.js pour les graphiques du tableau de bord.
-   [ ] Application locale sur `localhost`.
-   [ ] Devise : Ariary (Ar).

## 2. Méthode de travail

-   Avancer étape par étape.
-   Terminer et tester une fonctionnalité avant de passer à la suivante.
-   Garder les règles métier dans les modèles/services, pas dans les
    vues.
-   Vérifier les autorisations côté serveur.
-   Utiliser des requêtes préparées PDO.
-   Utiliser des transactions pour les opérations de stock.
-   Ne pas marquer une tâche comme terminée avant de l'avoir testée.

## 3. Étape 1 --- Préparation de l'environnement

### 1.1 Vérifier les outils

-   [ok] Vérifier la version PHP (`php -v`).
-   [ok] Vérifier que l'extension PDO SQLite est activée.
-   [] Vérifier Composer.(n'est pas encore utiliser)
-   [ok] Vérifier que le serveur PHP local fonctionne.
-   [ok] Créer le dossier du projet `StockEasy`.

### 1.2 Installer FlightPHP

-   [ ] Initialiser Composer.
-   [ ] Installer FlightPHP avec Composer.
-   [ ] Vérifier le chargement de l'autoloader.
-   [ok] Créer le point d'entrée `public/index.php`.
-   [ ] Configurer le serveur local et le routage vers le point
    d'entrée.
-   [ ] Créer une route de test et vérifier qu'elle répond.

### 1.3 Préparer l'architecture

-   [ ] Créer les dossiers `app/Controllers`.
-   [ ] Créer les dossiers `app/Models`.
-   [ ] Créer les dossiers `app/Services`.
-   [ ] Créer les dossiers `app/Middlewares`.
-   [ ] Créer les dossiers `app/Views`.
-   [ ] Créer `config/`.
-   [ ] Créer `database/`.
-   [ ] Créer `public/assets/css`, `public/assets/js` et
    `public/assets/images`.
-   [ ] Créer `routes/`.
-   [ ] Créer `storage/logs/` si nécessaire.
-   [ ] Configurer les chemins et l'autoload des classes.

**Validation de l'étape :** l'application démarre localement et une
route de test affiche une réponse.

## 4. Étape 2 --- Configuration SQLite et conception des données

### 2.1 Connexion à la base

-   [ ] Créer le fichier SQLite `database/stockeasy.sqlite`.
-   [ ] Créer une classe ou un service de connexion PDO.
-   [ ] Activer `PRAGMA foreign_keys = ON` sur chaque connexion SQLite.
-   [ ] Configurer le mode d'erreur PDO en exception.
-   [ ] Utiliser des requêtes préparées.
-   [ ] Tester une insertion et une lecture simples.

### 2.2 Créer les tables

-   [ ] `users` : comptes, hash du mot de passe et rôle.
-   [ ] `user_settings` : préférences utilisateur.
-   [ ] `password_resets` : demandes de réinitialisation.
-   [ ] `categories` : catégories des produits.
-   [ ] `suppliers` : fournisseurs.
-   [ ] `products` : fiches produits et seuil minimal.
-   [ ] `stock_movements` : entrées, sorties et initialisations.
-   [ ] `notifications` : notifications.
-   [ ] `activity_logs` : journal des actions.

### 2.3 Contraintes et données initiales

-   [ ] Définir les clés primaires et étrangères.
-   [ ] Définir les contraintes `NOT NULL`, `UNIQUE` et `CHECK` utiles.
-   [ ] Ajouter les index des références, dates et clés de recherche.
-   [ ] Définir les règles de suppression des données liées.
-   [ ] Créer un administrateur initial de manière sécurisée.
-   [ ] Ajouter quelques catégories de démonstration.
-   [ ] Vérifier les relations et contraintes.

**Validation de l'étape :** toutes les tables sont créées et les
relations SQLite fonctionnent.

## 5. Étape 3 --- Routes, navigation et interface générale

-   [ ] Définir les routes de l'application.
-   [ ] Créer le layout général.
-   [ ] Créer le menu latéral.
-   [ ] Afficher les menus selon le rôle.
-   [ ] Créer l'en-tête et la zone de contenu.
-   [ ] Ajouter le fil d'Ariane.
-   [ ] Créer la page d'accueil ou rediriger vers le tableau de bord
    après connexion.
-   [ ] Créer la page 404.
-   [ ] Prévoir des pages d'erreur compréhensibles.
-   [ ] Vérifier les liens et le comportement après rafraîchissement.

**Validation de l'étape :** navigation fonctionnelle, routes accessibles
et page 404 opérationnelle.

## 6. Étape 4 --- Authentification et autorisation

### Authentification

-   [ ] Créer le modèle `User`.
-   [ ] Créer le formulaire de connexion.
-   [ ] Vérifier les identifiants avec `password_verify()`.
-   [ ] Stocker les mots de passe avec `password_hash()`.
-   [ ] Créer la session après connexion.
-   [ ] Régénérer l'identifiant de session après authentification.
-   [ ] Ajouter la déconnexion.
-   [ ] Protéger les pages privées.
-   [ ] Limiter les tentatives de connexion.
-   [ ] Ajouter le flux de mot de passe oublié et de réinitialisation.
-   [ ] Ajouter la vérification e-mail si un service d'envoi est
    disponible.

### Autorisation

-   [ ] Définir les rôles `admin` et `gestionnaire`.
-   [ ] Créer un middleware de vérification de connexion.
-   [ ] Créer un middleware ou service de vérification des rôles.
-   [ ] Protéger chaque route et chaque action.
-   [ ] Vérifier les droits côté serveur, pas seulement dans les vues.
-   [ ] Tester l'accès direct à une URL interdite.
-   [ ] Tester les accès à des identifiants qui ne doivent pas être
    accessibles.

**Validation de l'étape :** connexion, déconnexion et droits des deux
rôles fonctionnent.

## 7. Étape 5 --- Gestion des catégories et fournisseurs

### Catégories

-   [ ] Lister les catégories.
-   [ ] Ajouter une catégorie.
-   [ ] Modifier une catégorie.
-   [ ] Consulter les détails si nécessaire.
-   [ ] Désactiver ou supprimer logiquement une catégorie.
-   [ ] Empêcher la suppression d'une catégorie encore utilisée.

### Fournisseurs

-   [ ] Lister les fournisseurs.
-   [ ] Ajouter un fournisseur.
-   [ ] Modifier un fournisseur.
-   [ ] Consulter les détails d'un fournisseur.
-   [ ] Afficher les produits associés.
-   [ ] Désactiver ou supprimer logiquement un fournisseur selon ses
    dépendances.

**Validation de l'étape :** les catégories et fournisseurs peuvent être
gérés sans casser les relations.

## 8. Étape 6 --- Gestion des produits

-   [ ] Créer le modèle `Product`.
-   [ ] Créer la liste des produits.
-   [ ] Ajouter un produit.
-   [ ] Modifier un produit.
-   [ ] Créer la fiche détaillée d'un produit.
-   [ ] Associer une catégorie.
-   [ ] Associer un fournisseur facultatif.
-   [ ] Vérifier l'unicité de la référence.
-   [ ] Valider les prix et le seuil minimal.
-   [ ] Ajouter la recherche.
-   [ ] Ajouter les filtres.
-   [ ] Ajouter le tri côté serveur.
-   [ ] Ajouter la pagination côté serveur.
-   [ ] Afficher un état vide si aucun produit ne correspond.
-   [ ] Conserver les filtres lors du retour vers la liste.
-   [ ] Ne pas permettre la modification directe de la quantité
    disponible.

**Validation de l'étape :** le CRUD des produits fonctionne et les
listes sont recherchables, filtrables, triables et paginées.

## 9. Étape 7 --- Mouvements et calcul du stock

### Règles communes

-   [ ] Définir les types `INITIALISATION`, `ENTREE` et `SORTIE`.
-   [ ] Créer un service métier de gestion des mouvements.
-   [ ] Calculer le stock à partir du stock initial et des mouvements
    validés.
-   [ ] Enregistrer chaque mouvement avec son auteur, sa date et son
    motif.
-   [ ] Utiliser une transaction SQLite pour chaque opération.
-   [ ] Prévoir une gestion d'erreur avec rollback.
-   [ ] Empêcher les quantités nulles ou négatives.

### Entrées

-   [ ] Créer le formulaire d'entrée.
-   [ ] Choisir le produit.
-   [ ] Saisir la quantité.
-   [ ] Saisir le fournisseur et la référence de document si
    disponibles.
-   [ ] Saisir le motif ou commentaire.
-   [ ] Valider et enregistrer l'entrée.
-   [ ] Vérifier que le stock augmente correctement.

### Sorties

-   [ ] Créer le formulaire de sortie.
-   [ ] Choisir le produit.
-   [ ] Afficher la quantité disponible.
-   [ ] Saisir la quantité à sortir.
-   [ ] Choisir le motif.
-   [ ] Refuser une sortie supérieure au stock disponible.
-   [ ] Enregistrer la sortie dans une transaction.
-   [ ] Vérifier que le stock diminue correctement.

### Historique

-   [ ] Créer la liste des mouvements.
-   [ ] Afficher le détail d'un mouvement.
-   [ ] Filtrer par période.
-   [ ] Filtrer par produit et catégorie.
-   [ ] Filtrer par type de mouvement.
-   [ ] Afficher l'historique depuis la fiche produit.
-   [ ] Prévoir une correction traçable plutôt que modifier
    silencieusement un mouvement validé.

**Validation de l'étape :** les quantités sont exactes, une sortie
excessive est refusée et l'historique est conservé.

## 10. Étape 8 --- Alertes et tableau de bord

### Alertes

-   [ ] Définir l'état `Disponible`.
-   [ ] Définir l'état `Stock faible`.
-   [ ] Définir l'état `Rupture`.
-   [ ] Comparer la quantité disponible au seuil minimal.
-   [ ] Afficher les alertes sur le tableau de bord.
-   [ ] Créer une liste des produits en stock faible ou en rupture.
-   [ ] Afficher un libellé ou une icône en plus de la couleur.

### Tableau de bord

-   [ ] Afficher le nombre de produits actifs.
-   [ ] Afficher le nombre de produits en stock faible.
-   [ ] Afficher le nombre de produits en rupture.
-   [ ] Afficher le nombre d'entrées sur la période.
-   [ ] Afficher le nombre de sorties sur la période.
-   [ ] Ajouter un filtre de période.
-   [ ] Ajouter un graphique des entrées et sorties.
-   [ ] Ajouter une répartition par catégorie si utile.
-   [ ] Ajouter des raccourcis vers les actions fréquentes.
-   [ ] Vérifier que les indicateurs correspondent aux données des
    listes.

**Validation de l'étape :** le tableau de bord affiche des chiffres
cohérents et des alertes correctes.

## 11. Étape 9 --- Suppression, corbeille et journal

-   [ ] Ajouter la confirmation avant suppression.
-   [ ] Mettre en place la suppression logique des produits.
-   [ ] Créer la liste de la corbeille.
-   [ ] Ajouter la restauration.
-   [ ] Réserver la suppression définitive à l'administrateur.
-   [ ] Empêcher les suppressions qui briseraient l'historique.
-   [ ] Enregistrer les actions sensibles dans `activity_logs`.
-   [ ] Tester les droits de suppression et de restauration.

**Validation de l'étape :** les éléments supprimés peuvent être
retrouvés et restaurés par un utilisateur autorisé.

## 12. Étape 10 --- Profil, paramètres et notifications

### Profil et paramètres

-   [ ] Afficher le profil de l'utilisateur connecté.
-   [ ] Modifier les informations personnelles autorisées.
-   [ ] Changer le mot de passe après vérification de l'ancien.
-   [ ] Enregistrer les préférences dans `user_settings`.
-   [ ] Conserver les préférences après déconnexion.
-   [ ] Ne pas permettre à un utilisateur de changer son propre rôle.
-   [ ] Vérifier l'adresse e-mail si elle est modifiée.

### Notifications et retours

-   [ ] Créer des messages de succès.
-   [ ] Créer des messages d'erreur compréhensibles.
-   [ ] Ajouter les avertissements de stock faible.
-   [ ] Afficher les états de chargement.
-   [ ] Afficher les états de liste vide.
-   [ ] Éviter les doubles soumissions.
-   [ ] Ne jamais afficher les traces SQL ou erreurs techniques brutes.

**Validation de l'étape :** le profil et les préférences sont
persistants et chaque action importante donne un retour compréhensible.

## 13. Étape 11 --- Tests fonctionnels et sécurité

### Tests métier

-   [ ] Créer un produit et vérifier sa référence.
-   [ ] Enregistrer une entrée et vérifier le nouveau stock.
-   [ ] Enregistrer une sortie et vérifier le nouveau stock.
-   [ ] Essayer une sortie supérieure au stock.
-   [ ] Vérifier les états disponible, faible et rupture.
-   [ ] Vérifier l'historique d'un produit.
-   [ ] Vérifier les filtres et la pagination.
-   [ ] Vérifier les indicateurs du tableau de bord.
-   [ ] Supprimer puis restaurer un produit.

### Tests de sécurité

-   [ ] Vérifier qu'un visiteur ne peut pas accéder aux pages privées.
-   [ ] Vérifier qu'un gestionnaire ne peut pas gérer les utilisateurs.
-   [ ] Vérifier les contrôles de droits sur les actions directes.
-   [ ] Vérifier le hash des mots de passe.
-   [ ] Vérifier les requêtes préparées.
-   [ ] Vérifier la protection CSRF des formulaires sensibles.
-   [ ] Vérifier l'échappement des données affichées.
-   [ ] Vérifier les limites de session.
-   [ ] Vérifier les contraintes et transactions SQLite.

### Tests d'interface

-   [ ] Vérifier les formulaires invalides.
-   [ ] Vérifier les messages de succès et d'erreur.
-   [ ] Vérifier les états de chargement et listes vides.
-   [ ] Vérifier les menus selon le rôle.
-   [ ] Vérifier la navigation et la page 404.
-   [ ] Vérifier l'affichage sur les tailles d'écran utilisées.

## 14. Étape 12 --- Vérification finale des 10 besoins du PDF

-   [ ] **1. Authentification :** inscription, connexion/déconnexion,
    mot de passe oublié, session et vérification e-mail si configurée.
-   [ ] **2. Autorisation :** rôles, pages protégées, droits par action
    et propriété des données.
-   [ ] **3. Navigation :** menu principal, routes, fil d'Ariane,
    accueil et page 404.
-   [ ] **4. Liste :** tableau/cartes, tri, recherche, filtres et
    pagination.
-   [ ] **5. Détail :** informations principales, données liées,
    historique, actions et retour vers la liste.
-   [ ] **6. Formulaire :** champs typés, validation, messages d'erreur,
    valeurs par défaut, annuler et enregistrer.
-   [ ] **7. Suppression :** confirmation, suppression logique,
    suppression définitive, corbeille et journal.
-   [ ] **8. Tableau de bord :** indicateurs clés, graphiques, période,
    alertes et raccourcis.
-   [ ] **9. Profil et paramètres :** informations personnelles,
    changement de mot de passe, préférences, langue et notifications.
-   [ ] **10. Retour utilisateur :** succès, erreur, chargement, liste
    vide et notifications.

## 15. Livrables finaux

-   [ ] Code source organisé.
-   [ ] Base SQLite initialisée.
-   [ ] Script SQL de création des tables.
-   [ ] Fichier README avec les prérequis et commandes de lancement.
-   [ ] Comptes de démonstration avec mots de passe temporaires.
-   [ ] Jeu de données de démonstration (produits, catégories et
    fournisseurs).
-   [ ] Tests fonctionnels principaux.
-   [ ] Captures des écrans principaux.
-   [ ] Documentation des fonctionnalités et des rôles.

## 16. Suivi de progression

Mettre à jour cette section au fur et à mesure.

  Étape                                  Statut    Notes
  -------------------------------------- --------- -------
  1\. Environnement et FlightPHP         À faire   
  2\. SQLite et tables                   À faire   
  3\. Routes et navigation               À faire   
  4\. Authentification et autorisation   À faire   
  5\. Catégories et fournisseurs         À faire   
  6\. Produits                           À faire   
  7\. Mouvements de stock                À faire   
  8\. Alertes et tableau de bord         À faire   
  9\. Corbeille et journal               À faire   
  10\. Profil et notifications           À faire   
  11\. Tests                             À faire   
  12\. Vérification des 10 besoins       À faire   

**Règle de progression :** une étape passe à « Terminée » seulement
après réalisation et validation de ses tests.
