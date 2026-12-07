# Checklist de suivie de la réalisation du projet.

## 1. Préparation du projet

- [ ] Créer le dossier du projet Quincaillerie
- [ ] Installer et configurer FlightPHP avec Composer
- [ ] Installer et configurer Bootstrap 5
- [ ] Créer l’architecture MVC (contrôleurs, modèles, vues)
- [ ] Configurer les routes principales
- [ ] Créer le fichier de configuration SQLite
- [ ] Créer le fichier `.gitignore` et initialiser Git

## 2. Base de données

- [ ] Créer le fichier SQLite
- [ ] Créer les tables `utilisateurs`, `categories` et `produits`
- [ ] Créer les tables `commandes` et `lignes_commande`
- [ ] Créer les tables `mouvements_stock` et `journaux_audit`
- [ ] Créer la table `parametres_utilisateur`
- [ ] Définir les clés étrangères et les contraintes
- [ ] Créer les vues SQL pour le calcul du stock et les statistiques
- [ ] Créer les index et les déclencheurs nécessaires
- [ ] Tester les relations et les règles d’intégrité

## 3. Interface et navigation

- [ ] Créer le template principal de l’application
- [ ] Créer le menu de navigation et la barre supérieure
- [ ] Créer les pages de connexion et d’inscription
- [ ] Créer les pages d’erreur 403 et 404
- [ ] Créer les composants de messages succès, erreur et validation
- [ ] Adapter l’interface aux mobiles et aux ordinateurs

## 4. Authentification et autorisations

- [ ] Créer l’inscription des clients
- [ ] Créer la connexion et la déconnexion
- [ ] Sécuriser les mots de passe avec `password_hash()` et `password_verify()`
- [ ] Mettre en place les sessions sécurisées
- [ ] Créer les middleware d’authentification
- [ ] Gérer les rôles administrateur, gestionnaire et client
- [ ] Protéger les routes selon les permissions
- [ ] Créer la gestion du profil utilisateur

## 5. Gestion des utilisateurs

- [ ] Afficher la liste des utilisateurs
- [ ] Consulter les détails d’un utilisateur
- [ ] Créer un utilisateur gestionnaire
- [ ] Modifier les informations d’un utilisateur
- [ ] Activer ou désactiver un compte
- [ ] Gérer les rôles et les permissions
- [ ] Empêcher la désactivation du dernier administrateur

## 6. Gestion des catégories

- [ ] Afficher la liste des catégories
- [ ] Ajouter une catégorie
- [ ] Modifier une catégorie
- [ ] Afficher les produits d’une catégorie
- [ ] Désactiver ou supprimer logiquement une catégorie
- [ ] Ajouter la recherche et la pagination

## 7. Gestion des produits

- [ ] Afficher la liste des produits
- [ ] Ajouter un produit
- [ ] Consulter les détails d’un produit
- [ ] Modifier les informations d’un produit
- [ ] Associer un produit à une catégorie
- [ ] Gérer les références et les prix
- [ ] Gérer les seuils d’alerte
- [ ] Désactiver ou supprimer logiquement un produit
- [ ] Ajouter la recherche, les filtres et la pagination

## 8. Gestion du stock

- [ ] Créer un mouvement d’initialisation du stock
- [ ] Enregistrer une entrée de stock
- [ ] Enregistrer une sortie de stock
- [ ] Afficher l’historique des mouvements
- [ ] Afficher la quantité disponible de chaque produit
- [ ] Détecter les produits en stock faible
- [ ] Empêcher les sorties supérieures au stock disponible
- [ ] Enregistrer l’utilisateur responsable de chaque mouvement

## 9. Panier et commandes client

- [ ] Créer le panier client
- [ ] Ajouter un produit au panier
- [ ] Modifier les quantités du panier
- [ ] Supprimer un produit du panier
- [ ] Calculer le total de la commande
- [ ] Créer une commande en brouillon ou en attente
- [ ] Afficher les commandes du client connecté
- [ ] Consulter les détails d’une commande
- [ ] Empêcher un client de consulter les commandes d’un autre client

## 10. Traitement des commandes

- [ ] Afficher les commandes à traiter
- [ ] Consulter les détails d’une commande
- [ ] Vérifier la disponibilité du stock
- [ ] Confirmer une commande
- [ ] Déduire le stock avec des mouvements de sortie
- [ ] Annuler une commande selon les règles métier
- [ ] Marquer une commande comme livrée
- [ ] Enregistrer l’utilisateur ayant traité la commande
- [ ] Sécuriser la confirmation avec une transaction SQLite

## 11. Tableau de bord et statistiques

- [ ] Créer le tableau de bord administrateur
- [ ] Créer le tableau de bord gestionnaire
- [ ] Créer le tableau de bord client
- [ ] Afficher le nombre de produits et de catégories
- [ ] Afficher les commandes en attente
- [ ] Afficher les produits en stock faible
- [ ] Afficher les derniers mouvements de stock
- [ ] Afficher les statistiques des commandes et du stock

## 12. Profil et paramètres

- [ ] Afficher le profil utilisateur
- [ ] Modifier le nom et l’adresse e-mail
- [ ] Modifier le mot de passe
- [ ] Gérer les préférences utilisateur
- [ ] Valider les modifications et afficher les retours utilisateur

## 13. Sécurité et tests

- [ ] Utiliser des requêtes SQL préparées
- [ ] Ajouter une protection CSRF aux formulaires
- [ ] Échapper les données affichées pour éviter les XSS
- [ ] Vérifier les autorisations côté serveur
- [ ] Tester les règles de stock et les commandes
- [ ] Tester les erreurs de validation des formulaires
- [ ] Tester les accès interdits entre les rôles
- [ ] Tester les transactions et les cas d’échec
- [ ] Vérifier les contraintes de la base de données