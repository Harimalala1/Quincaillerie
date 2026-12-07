# CAHIER DES CHARGES
## Application web de gestion de stock d’une quincaillerie

---

## 1. Contexte et présentation du projet

Dans le cadre de la gestion quotidienne d’une quincaillerie, le suivi des produits et des quantités disponibles est essentiel. Une gestion manuelle ou dispersée des stocks peut entraîner des erreurs, des pertes de temps, des ruptures de stock et des difficultés à retrouver l’historique des opérations.

Le présent projet consiste à concevoir et à développer une application web de gestion de stock destinée à une quincaillerie. L’application permettra de centraliser les informations relatives aux produits, aux catégories, aux fournisseurs et aux mouvements de stock, tout en contrôlant les accès selon les rôles des utilisateurs.

## 2. Objectifs du projet

### 2.1. Objectif général

Mettre en place une application web simple, fiable et sécurisée permettant de gérer efficacement le stock d’une quincaillerie.

### 2.2. Objectifs spécifiques

- Enregistrer et gérer les produits de la quincaillerie.
- Organiser les produits par catégories.
- Enregistrer et gérer les fournisseurs.
- Enregistrer les entrées et les sorties de stock.
- Consulter la quantité disponible pour chaque produit.
- Consulter l’historique des mouvements de stock.
- Signaler les produits dont le stock est faible ou nul.
- Fournir un tableau de bord présentant les principales informations.
- Contrôler l’accès aux fonctionnalités selon le rôle de l’utilisateur.

## 3. Périmètre du projet

### 3.1. Fonctionnalités incluses

L’application couvrira les fonctionnalités suivantes :

- Authentification et déconnexion des utilisateurs.
- Gestion des utilisateurs et de leurs rôles.
- Gestion des produits.
- Gestion des catégories.
- Gestion des fournisseurs.
- Enregistrement des entrées de stock.
- Enregistrement des sorties de stock.
- Consultation de l’historique des mouvements.
- Consultation de l’état du stock et des alertes.
- Tableau de bord.
- Gestion du profil et de certains paramètres.
- Suppression logique et restauration des éléments lorsque cette fonctionnalité est prévue.

### 3.2. Fonctionnalités exclues

La première version ne vise pas nécessairement à prendre en charge la comptabilité complète, la paie, la gestion du personnel, la facturation avancée ou la vente en ligne. Ces fonctionnalités pourront être envisagées dans une version ultérieure.

## 4. Acteurs et rôles des utilisateurs

L’application prévoit deux rôles principaux.

### 4.1. Administrateur

L’administrateur dispose des droits de gestion les plus élevés. Il peut notamment :

- Gérer les comptes utilisateurs.
- Attribuer les rôles et contrôler les accès.
- Gérer les produits, catégories et fournisseurs.
- Consulter les mouvements de stock.
- Accéder au tableau de bord.
- Consulter les journaux d’activité et les paramètres autorisés.

### 4.2. Gestionnaire

Le gestionnaire utilise l’application pour les opérations courantes. Selon les autorisations définies, il peut :

- Consulter les produits et les quantités disponibles.
- Ajouter ou modifier les informations des produits.
- Enregistrer les entrées de stock.
- Enregistrer les sorties de stock.
- Consulter l’historique des mouvements.
- Consulter les alertes et le tableau de bord.

Les droits exacts du gestionnaire seront définis lors de la mise en œuvre. Il ne doit pas pouvoir effectuer les opérations réservées à l’administrateur.

## 5. Description des fonctionnalités

### 5.1. Authentification

L’application doit permettre aux utilisateurs de se connecter à l’aide de leurs identifiants.

Fonctionnalités attendues :

- Formulaire de connexion.
- Vérification des identifiants.
- Gestion des sessions.
- Déconnexion sécurisée.
- Protection des pages réservées aux utilisateurs connectés.
- Vérification du rôle avant l’accès aux fonctionnalités protégées.

Les mots de passe doivent être stockés sous forme de hachage sécurisé et jamais en clair.

### 5.2. Gestion des produits

L’application doit permettre d’ajouter, consulter, modifier et désactiver les produits.

Informations principales d’un produit :

- Référence du produit.
- Nom ou désignation.
- Description.
- Catégorie.
- Fournisseur, si applicable.
- Prix d’achat, si retenu dans le périmètre.
- Prix de vente, si retenu dans le périmètre.
- Quantité initiale ou quantité disponible calculée.
- Seuil minimal de stock.
- Date de création et date de modification.

La référence d’un produit doit être unique.

### 5.3. Gestion des catégories

Cette fonctionnalité permet de classer les produits.

L’utilisateur autorisé doit pouvoir :

- Ajouter une catégorie.
- Consulter la liste des catégories.
- Modifier une catégorie.
- Désactiver ou supprimer logiquement une catégorie lorsque cela ne compromet pas les données liées aux produits.

### 5.4. Gestion des fournisseurs

L’application doit permettre d’enregistrer les informations des fournisseurs.

Informations possibles :

- Nom du fournisseur.
- Nom du contact.
- Numéro de téléphone.
- Adresse e-mail.
- Adresse.
- Autres informations utiles.

L’utilisateur autorisé doit pouvoir ajouter, consulter, modifier et désactiver un fournisseur.

### 5.5. Gestion des entrées de stock

Une entrée correspond à une augmentation de la quantité disponible d’un produit.

Lors de l’enregistrement d’une entrée, l’application doit notamment conserver :

- Le produit concerné.
- La quantité entrée.
- La date de l’opération.
- L’utilisateur ayant effectué l’opération.
- Une remarque ou un motif, si nécessaire.

La quantité entrée doit être strictement positive.

### 5.6. Gestion des sorties de stock

Une sortie correspond à une diminution de la quantité disponible d’un produit.

Lors de l’enregistrement d’une sortie, l’application doit conserver :

- Le produit concerné.
- La quantité sortie.
- La date de l’opération.
- L’utilisateur ayant effectué l’opération.
- Le motif ou une remarque, si nécessaire.

L’application doit vérifier que la quantité disponible est suffisante avant de valider la sortie. Le stock ne doit jamais devenir négatif.

### 5.7. Historique des mouvements

L’application doit conserver l’historique des entrées et des sorties.

L’historique doit permettre de retrouver, selon les filtres disponibles :

- Le produit concerné.
- Le type de mouvement.
- La quantité.
- La date.
- L’utilisateur responsable.
- Le motif ou la remarque.

Les mouvements validés ne doivent pas être modifiés ou supprimés directement. Une erreur doit être corrigée par une opération de régularisation ou un mouvement compensatoire, avec une trace de l’opération.

## 6. Gestion du stock et des alertes

La quantité disponible doit être déterminée à partir des mouvements enregistrés.

**Principe de calcul :**

`Stock disponible = Stock initial + Total des entrées - Total des sorties`

L’application doit permettre d’identifier les situations suivantes :

- **Stock disponible :** la quantité est supérieure au seuil minimal.
- **Stock faible :** la quantité est inférieure ou égale au seuil minimal, tout en restant supérieure à zéro.
- **Rupture de stock :** la quantité disponible est égale à zéro.

Les seuils doivent pouvoir être définis pour chaque produit. Les produits en stock faible ou en rupture doivent être facilement repérables dans l’interface.

## 7. Tableau de bord

Le tableau de bord doit présenter une vue synthétique de l’activité de stock.

Indicateurs possibles :

- Nombre total de produits.
- Nombre de catégories.
- Nombre de fournisseurs.
- Nombre de produits en stock faible.
- Nombre de produits en rupture.
- Nombre d’entrées enregistrées.
- Nombre de sorties enregistrées.

Des graphiques peuvent compléter ces indicateurs, par exemple pour représenter les mouvements de stock sur une période ou la répartition des produits par catégorie.

## 8. Profil et paramètres

Chaque utilisateur doit pouvoir consulter les informations de son profil et modifier les informations personnelles autorisées.

Les paramètres généraux doivent être accessibles uniquement aux utilisateurs disposant des droits nécessaires.

## 9. Suppression et corbeille

Lorsque cela est nécessaire, l’application doit privilégier la suppression logique plutôt que la suppression définitive.

Un élément supprimé logiquement n’est plus affiché dans les listes ordinaires, mais ses informations restent conservées afin de préserver l’historique et les relations avec les autres données.

Si une corbeille est mise en place, elle devra permettre aux utilisateurs autorisés de consulter les éléments supprimés et de les restaurer lorsque cela est possible.

## 10. Navigation et interface utilisateur

L’interface doit être claire, cohérente et facile à utiliser.

Elle devra notamment comporter :

- Une page de connexion.
- Un tableau de bord.
- Un menu de navigation.
- Des pages de consultation sous forme de tableaux.
- Des formulaires d’ajout et de modification.
- Des messages de confirmation ou d’erreur.
- Des indications visuelles pour les stocks faibles et les ruptures.

L’interface sera adaptée aux écrans d’ordinateur, de tablette et de téléphone dans la mesure permise par le framework utilisé.

## 11. Exigences non fonctionnelles

### 11.1. Sécurité

- Utiliser des requêtes préparées pour accéder à la base de données.
- Hacher les mots de passe.
- Contrôler les sessions et les autorisations.
- Valider les données reçues par les formulaires côté serveur.
- Protéger les formulaires contre les attaques courantes, notamment les injections SQL et les attaques CSRF.
- Échapper les données affichées afin de limiter les risques de XSS.

### 11.2. Fiabilité

- Vérifier les quantités avant chaque mouvement.
- Utiliser des transactions pour les opérations qui modifient le stock.
- Préserver l’historique des mouvements.
- Prévoir des sauvegardes régulières de la base de données.

### 11.3. Performance

L’application doit effectuer les opérations courantes dans un délai raisonnable. Les requêtes à la base de données devront être adaptées et les listes pourront être paginées lorsque leur volume devient important.

### 11.4. Ergonomie

Les menus, formulaires, tableaux et messages doivent être compréhensibles. Les actions importantes doivent être clairement identifiées.

## 12. Architecture technique

### 12.1. Technologies utilisées

- **Langage côté serveur :** PHP.
- **Framework web :** FlightPHP.
- **Base de données :** SQLite.
- **Accès aux données :** PDO.
- **Interface :** HTML, CSS et JavaScript.
- **Framework CSS :** Bootstrap 5.
- **Gestion des dépendances :** Composer.

### 12.2. Architecture logicielle

L’application suivra une architecture MVC (Modèle-Vue-Contrôleur).

- **Modèle :** gère l’accès aux données et les opérations métier.
- **Vue :** affiche les pages et les formulaires.
- **Contrôleur :** reçoit les requêtes, applique les traitements nécessaires et sélectionne les vues.

Cette organisation vise à séparer les responsabilités et à faciliter la maintenance de l’application.

### 12.3. Organisation indicative des fichiers

```text
StockManager/
├── app/
│   ├── controllers/
│   ├── models/
│   ├── views/
│   └── middleware/
├── config/
│   └── base_donnees.php
├── migrations/
├── public/
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   └── images/
│   └── index.php
├── routes/
│   └── web.php
├── base_donnees/
│   └── stockmanager.sqlite
├── vendor/
├── composer.json
└── README.md
```

Cette arborescence est indicative et pourra être adaptée pendant le développement.

## 13. Structure prévisionnelle de la base de données

La base de données pourra notamment contenir les tables suivantes :

| Table | Rôle |
|---|---|
| `utilisateurs` | Comptes, identifiants et rôles des utilisateurs |
| `categories` | Catégories de produits |
| `produits` | Informations sur les produits |
| `fournisseurs` | Informations sur les fournisseurs |
| `mouvements_stock` | Historique des entrées et sorties |
| `parametres_utilisateur` | Préférences des utilisateurs |
| `journaux_audit` | Historique de certaines actions importantes |

### Relations principales

- Un produit appartient à une catégorie.
- Un produit peut être associé à un fournisseur.
- Un produit peut posséder plusieurs mouvements de stock.
- Un utilisateur peut enregistrer plusieurs mouvements.
- Les journaux d’audit peuvent référencer l’utilisateur ayant effectué une action.

La structure définitive, les champs, les contraintes et les index seront précisés lors de la conception détaillée de la base de données.

## 14. Règles de gestion

1. Chaque produit doit posséder une référence unique.
2. Une quantité d’entrée ou de sortie doit être strictement positive.
3. Une sortie ne peut pas être validée si le stock disponible est insuffisant.
4. Le stock disponible ne doit jamais être négatif.
5. Chaque mouvement doit être associé à un produit et à l’utilisateur qui l’a enregistré.
6. Les mouvements validés doivent être conservés dans l’historique.
7. Une correction doit être traçable et ne doit pas effacer silencieusement le mouvement initial.
8. Le seuil minimal de stock doit être défini pour chaque produit lorsque les alertes sont utilisées.
9. Seuls les utilisateurs autorisés peuvent accéder aux fonctionnalités protégées.
10. Les suppressions doivent préserver l’intégrité des données et l’historique.

## 15. Planning prévisionnel

| Étape | Travaux prévus |
|---|---|
| 1. Analyse | Étude des besoins et définition des fonctionnalités |
| 2. Conception | Conception de la base de données et de l’architecture MVC |
| 3. Installation | Mise en place de PHP, FlightPHP, Composer et SQLite |
| 4. Structure du projet | Création des dossiers, routes, modèles, contrôleurs et vues |
| 5. Authentification | Connexion, déconnexion, sessions et contrôle des rôles |
| 6. Utilisateurs | Gestion des comptes et des autorisations |
| 7. Catégories | Gestion des catégories de produits |
| 8. Produits | Gestion des fiches produits |
| 9. Fournisseurs | Gestion des fournisseurs |
| 10. Mouvements | Entrées, sorties et historique du stock |
| 11. Tableau de bord | Indicateurs, alertes et graphiques |
| 12. Profil et paramètres | Gestion du profil et des paramètres autorisés |
| 13. Tests | Tests fonctionnels, tests de sécurité et corrections |
| 14. Documentation | Rédaction du guide d’utilisation et de la documentation technique |
| 15. Livraison | Démonstration et remise de l’application |

Le calendrier précis sera établi en fonction de la durée disponible et de l’avancement du développement.

## 16. Tests et critères d’acceptation

L’application sera considérée comme fonctionnelle lorsque les vérifications suivantes seront concluantes :

- Un utilisateur peut se connecter et se déconnecter.
- Les pages protégées ne sont pas accessibles sans authentification.
- Les droits diffèrent selon le rôle de l’utilisateur.
- Un utilisateur autorisé peut créer, consulter et modifier un produit.
- Les catégories et les fournisseurs peuvent être gérés.
- Une entrée de stock augmente correctement la quantité disponible.
- Une sortie de stock diminue correctement la quantité disponible.
- Une sortie supérieure au stock disponible est refusée.
- L’historique conserve les informations des mouvements.
- Les produits en stock faible ou en rupture sont identifiés.
- Le tableau de bord affiche des indicateurs cohérents avec les données.
- Les données restent présentes après fermeture et réouverture de l’application.

## 17. Livrables attendus

À la fin du projet, les livrables prévus sont :

- Le code source de l’application.
- Le fichier de base de données SQLite et les scripts de création ou de migration.
- Les fichiers de configuration nécessaires.
- La documentation technique.
- Le guide d’utilisation.
- Un jeu de données de démonstration, si nécessaire.
- Une présentation ou démonstration de l’application.
