# Structure de la base de données

## 1. Présentation générale

La base de données `stockmanager.sqlite` est destinée à une application
de gestion de stock développée avec PHP, FlightPHP et SQLite.

Elle permet de gérer :

-   les comptes et les rôles des utilisateurs ;
-   les catégories et les produits ;
-   les entrées et les sorties de stock ;
-   les commandes passées par les clients ;
-   les paramètres personnels des utilisateurs ;
-   l'historique des actions importantes.

Le stock disponible est **calculé à partir des mouvements de stock**. Il
n'est donc pas enregistré directement dans la table `produits`, afin
d'éviter les incohérences entre une quantité stockée et son historique.

## 2. Rôles des utilisateurs

La table `utilisateurs` prend en charge trois rôles :

  -----------------------------------------------------------------------
  Rôle                                Responsabilités principales
  ----------------------------------- -----------------------------------
  `administrateur`                    Gérer les utilisateurs, les
                                      produits, les catégories, le stock
                                      et consulter les rapports.

  `gestionnaire`                      Gérer les produits et les
                                      catégories, enregistrer les
                                      mouvements et traiter les commandes
                                      selon les permissions définies.

  `client`                            Consulter le catalogue, passer des
                                      commandes et suivre ses propres
                                      commandes.
  -----------------------------------------------------------------------

Les autorisations doivent être vérifiées côté serveur dans les
contrôleurs ou les middleware FlightPHP. Masquer un lien dans le menu ne
constitue pas une protection suffisante.

## 3. Tables

La structure comprend huit tables.

### 3.1 `utilisateurs`

Contient les comptes de toutes les personnes qui utilisent
l'application.

  -------------------------------------------------------------------------------
  Champ                 Type SQLite       Contraintes         Description
  --------------------- ----------------- ------------------- -------------------
  `id`                  INTEGER           PRIMARY KEY         Identifiant de
                                          AUTOINCREMENT       l'utilisateur

  `nom`                 TEXT              NOT NULL            Nom complet

  `email`               TEXT              NOT NULL, UNIQUE,   Adresse
                                          COLLATE NOCASE      électronique

  `mot_de_passe`        TEXT              NOT NULL            Empreinte du mot de
                                                              passe créée avec
                                                              `password_hash()`

  `role`                TEXT              NOT NULL, DEFAULT   `administrateur`,
                                          `gestionnaire`,     `gestionnaire` ou
                                          CHECK               `client`

  `actif`               INTEGER           NOT NULL, DEFAULT   Indique si le
                                          1, CHECK 0 ou 1     compte est actif

  `date_creation`       TEXT              NOT NULL, DEFAULT   Date de création
                                          CURRENT_TIMESTAMP   

  `date_modification`   TEXT              NOT NULL, DEFAULT   Dernière
                                          CURRENT_TIMESTAMP   modification
  -------------------------------------------------------------------------------

**Règles :** - L'adresse électronique doit être unique sans distinction
entre majuscules et minuscules. - Le mot de passe ne doit jamais être
enregistré en clair. - Un compte inactif ne doit pas pouvoir se
connecter. - La création publique d'un compte doit attribuer le rôle
`client` par défaut. La création d'un administrateur doit être réservée
à une procédure protégée.

### 3.2 `categories`

Regroupe les produits par catégorie.

  -----------------------------------------------------------------------------
  Champ                 Type SQLite       Contraintes         Description
  --------------------- ----------------- ------------------- -----------------
  `id`                  INTEGER           PRIMARY KEY         Identifiant de la
                                          AUTOINCREMENT       catégorie

  `nom`                 TEXT              NOT NULL, UNIQUE,   Nom de la
                                          COLLATE NOCASE      catégorie

  `description`         TEXT              NULL autorisé       Description

  `actif`               INTEGER           NOT NULL, DEFAULT   État de la
                                          1, CHECK 0 ou 1     catégorie

  `date_suppression`    TEXT              NULL autorisé       Date de
                                                              suppression
                                                              logique

  `date_creation`       TEXT              NOT NULL, DEFAULT   Date de création
                                          CURRENT_TIMESTAMP   

  `date_modification`   TEXT              NOT NULL, DEFAULT   Dernière
                                          CURRENT_TIMESTAMP   modification
  -----------------------------------------------------------------------------

**Règles :** - Une catégorie contenant des produits ne doit pas être
supprimée physiquement. - Une catégorie désactivée ou supprimée
logiquement ne doit plus être proposée pour la création de nouveaux
produits. - Les produits historiques doivent conserver leur catégorie de
référence.

### 3.3 `produits`

Contient les informations du catalogue.

  -----------------------------------------------------------------------------
  Champ                 Type SQLite       Contraintes         Description
  --------------------- ----------------- ------------------- -----------------
  `id`                  INTEGER           PRIMARY KEY         Identifiant du
                                          AUTOINCREMENT       produit

  `categorie_id`        INTEGER           NOT NULL, FOREIGN   Catégorie du
                                          KEY                 produit

  `nom`                 TEXT              NOT NULL            Nom du produit

  `reference`           TEXT              NOT NULL, UNIQUE,   Référence unique
                                          COLLATE NOCASE      ou SKU

  `description`         TEXT              NULL autorisé       Description du
                                                              produit

  `prix_achat`          INTEGER           NOT NULL, DEFAULT   Prix d'achat en
                                          0, CHECK \>= 0      unité monétaire
                                                              entière

  `prix_vente`          INTEGER           NOT NULL, DEFAULT   Prix de vente en
                                          0, CHECK \>= 0      unité monétaire
                                                              entière

  `unite`               TEXT              NOT NULL, DEFAULT   Unité de mesure
                                          `piece`             

  `seuil_alerte`        REAL              NOT NULL, DEFAULT   Seuil déclenchant
                                          0, CHECK \>= 0      une alerte

  `actif`               INTEGER           NOT NULL, DEFAULT   État du produit
                                          1, CHECK 0 ou 1     

  `date_suppression`    TEXT              NULL autorisé       Date de
                                                              suppression
                                                              logique

  `date_creation`       TEXT              NOT NULL, DEFAULT   Date de création
                                          CURRENT_TIMESTAMP   

  `date_modification`   TEXT              NOT NULL, DEFAULT   Dernière
                                          CURRENT_TIMESTAMP   modification
  -----------------------------------------------------------------------------

**Clé étrangère :** - `categorie_id` référence `categories(id)` avec
`ON DELETE RESTRICT`.

**Règles :** - La référence d'un produit doit être unique. - Un produit
ayant des mouvements ou des lignes de commande doit être désactivé
plutôt que supprimé physiquement. - Le stock n'est pas enregistré dans
cette table : il est calculé par la vue `vue_stock`. - Les prix sont
enregistrés en nombres entiers dans l'unité monétaire choisie. Si
l'application doit gérer des fractions monétaires, le modèle devra être
adapté.

### 3.4 `commandes`

Contient les commandes créées par les clients.

  -----------------------------------------------------------------------------
  Champ                 Type SQLite       Contraintes         Description
  --------------------- ----------------- ------------------- -----------------
  `id`                  INTEGER           PRIMARY KEY         Identifiant de la
                                          AUTOINCREMENT       commande

  `client_id`           INTEGER           NOT NULL, FOREIGN   Utilisateur ayant
                                          KEY                 passé la commande

  `reference`           TEXT              NOT NULL, UNIQUE    Référence lisible
                                                              de la commande

  `statut`              TEXT              NOT NULL, DEFAULT   État de la
                                          `brouillon`, CHECK  commande

  `commentaire`         TEXT              NULL autorisé       Commentaire du
                                                              client ou du
                                                              personnel

  `traitee_par`         INTEGER           NULL, FOREIGN KEY   Utilisateur ayant
                                                              traité la
                                                              commande

  `date_traitement`     TEXT              NULL autorisé       Date du
                                                              traitement

  `date_creation`       TEXT              NOT NULL, DEFAULT   Date de création
                                          CURRENT_TIMESTAMP   

  `date_modification`   TEXT              NOT NULL, DEFAULT   Dernière
                                          CURRENT_TIMESTAMP   modification
  -----------------------------------------------------------------------------

**Statuts prévus :**

  Statut         Signification
  -------------- ----------------------------------------------
  `brouillon`    Commande en cours de préparation
  `en_attente`   Commande envoyée et en attente de traitement
  `confirmee`    Commande acceptée
  `annulee`      Commande annulée
  `livree`       Commande livrée

**Clés étrangères :** - `client_id` référence `utilisateurs(id)` avec
`ON DELETE RESTRICT`. - `traitee_par` référence `utilisateurs(id)` avec
`ON DELETE RESTRICT`.

**Règles :** - Le propriétaire d'une commande doit avoir le rôle
`client`. - Un client ne peut consulter que ses propres commandes. - La
confirmation et l'annulation doivent suivre un processus contrôlé côté
serveur. - Le passage à `confirmee` doit déclencher, dans une
transaction, la vérification du stock et l'enregistrement des sorties
correspondantes.

### 3.5 `lignes_commande`

Contient les produits et les quantités de chaque commande.

  -----------------------------------------------------------------------
  Champ             Type SQLite       Contraintes       Description
  ----------------- ----------------- ----------------- -----------------
  `id`              INTEGER           PRIMARY KEY       Identifiant de la
                                      AUTOINCREMENT     ligne

  `commande_id`     INTEGER           NOT NULL, FOREIGN Commande
                                      KEY               concernée

  `produit_id`      INTEGER           NOT NULL, FOREIGN Produit commandé
                                      KEY               

  `quantite`        REAL              NOT NULL, CHECK   Quantité
                                      \> 0              commandée

  `prix_unitaire`   INTEGER           NOT NULL, CHECK   Prix unitaire au
                                      \>= 0             moment de la
                                                        commande

  `montant_ligne`   INTEGER           NOT NULL, CHECK   Montant total de
                                      \>= 0             la ligne

  `nom_produit`     TEXT              NOT NULL          Nom du produit
                                                        conservé comme
                                                        historique
  -----------------------------------------------------------------------

**Clés étrangères :** - `commande_id` référence `commandes(id)` avec
`ON DELETE RESTRICT`. - `produit_id` référence `produits(id)` avec
`ON DELETE RESTRICT`.

**Contrainte d'unicité :** - `UNIQUE (commande_id, produit_id)` : un
produit ne peut apparaître qu'une fois dans une commande. Sa quantité
doit être mise à jour sur la ligne existante.

**Règle de calcul :**

`montant_ligne = arrondi(quantite × prix_unitaire)`

Le prix et le nom du produit sont conservés dans la ligne afin de
préserver l'historique même si le catalogue évolue.

### 3.6 `mouvements_stock`

Enregistre toutes les entrées et sorties de stock. Cette table constitue
l'historique de référence du stock.

  --------------------------------------------------------------------------------
  Champ                  Type SQLite       Contraintes         Description
  ---------------------- ----------------- ------------------- -------------------
  `id`                   INTEGER           PRIMARY KEY         Identifiant du
                                           AUTOINCREMENT       mouvement

  `produit_id`           INTEGER           NOT NULL, FOREIGN   Produit concerné
                                           KEY                 

  `utilisateur_id`       INTEGER           NOT NULL, FOREIGN   Utilisateur
                                           KEY                 responsable

  `commande_id`          INTEGER           NULL, FOREIGN KEY   Commande à
                                                               l'origine de la
                                                               sortie, si
                                                               applicable

  `type_mouvement`       TEXT              NOT NULL, CHECK     `initialisation`,
                                                               `entree` ou
                                                               `sortie`

  `quantite`             REAL              NOT NULL, CHECK \>  Quantité déplacée
                                           0                   

  `cout_unitaire`        INTEGER           NULL autorisé,      Coût unitaire du
                                           CHECK \>= 0         mouvement

  `motif`                TEXT              NOT NULL            Motif du mouvement

  `reference_document`   TEXT              NULL autorisé       Référence d'un
                                                               document
                                                               justificatif

  `date_mouvement`       TEXT              NOT NULL, DEFAULT   Date effective du
                                           CURRENT_TIMESTAMP   mouvement

  `date_creation`        TEXT              NOT NULL, DEFAULT   Date
                                           CURRENT_TIMESTAMP   d'enregistrement
  --------------------------------------------------------------------------------

**Clés étrangères :** - `produit_id` référence `produits(id)` avec
`ON DELETE RESTRICT`. - `utilisateur_id` référence `utilisateurs(id)`
avec `ON DELETE RESTRICT`. - `commande_id` référence `commandes(id)`
avec `ON DELETE RESTRICT`.

**Types de mouvements :**

  Type                           Effet sur le stock
  ------------------ ------------------------------
  `initialisation`     Ajoute une quantité initiale
  `entree`                      Ajoute une quantité
  `sortie`                      Retire une quantité

**Règles :** - La quantité doit toujours être strictement positive. -
Une sortie ne doit jamais rendre le stock négatif. - Une initialisation
ne doit être enregistrée qu'une seule fois par produit. - Les mouvements
validés ne doivent pas être modifiés ou supprimés. Une correction doit
être enregistrée par un nouveau mouvement compensatoire. - Une sortie
liée à une commande doit être cohérente avec les lignes de cette
commande.

### 3.7 `parametres_utilisateur`

Stocke les préférences propres à chaque utilisateur.

  -----------------------------------------------------------------------------
  Champ                 Type SQLite       Contraintes         Description
  --------------------- ----------------- ------------------- -----------------
  `id`                  INTEGER           PRIMARY KEY         Identifiant
                                          AUTOINCREMENT       

  `utilisateur_id`      INTEGER           NOT NULL, FOREIGN   Utilisateur
                                          KEY                 propriétaire

  `cle`                 TEXT              NOT NULL            Nom du paramètre

  `valeur`              TEXT              NULL autorisé       Valeur du
                                                              paramètre

  `date_modification`   TEXT              NOT NULL, DEFAULT   Dernière
                                          CURRENT_TIMESTAMP   modification
  -----------------------------------------------------------------------------

**Clé étrangère :** - `utilisateur_id` référence `utilisateurs(id)` avec
`ON DELETE CASCADE`.

**Contrainte d'unicité :** - `UNIQUE (utilisateur_id, cle)` : un
utilisateur ne peut avoir qu'une valeur par paramètre.

Exemples de paramètres : thème de l'interface, langue, préférence de
notification.

### 3.8 `journaux_audit`

Enregistre les actions importantes réalisées dans l'application.

  --------------------------------------------------------------------------
  Champ              Type SQLite       Contraintes         Description
  ------------------ ----------------- ------------------- -----------------
  `id`               INTEGER           PRIMARY KEY         Identifiant
                                       AUTOINCREMENT       

  `utilisateur_id`   INTEGER           NULL, FOREIGN KEY   Auteur de
                                                           l'action

  `action`           TEXT              NOT NULL            Action réalisée

  `type_entite`      TEXT              NOT NULL            Type d'objet
                                                           concerné

  `entite_id`        INTEGER           NULL                Identifiant de
                                                           l'objet concerné

  `details`          TEXT              NULL autorisé       Informations
                                                           complémentaires

  `date_creation`    TEXT              NOT NULL, DEFAULT   Date de l'action
                                       CURRENT_TIMESTAMP   
  --------------------------------------------------------------------------

**Clé étrangère :** - `utilisateur_id` référence `utilisateurs(id)` avec
`ON DELETE SET NULL`.

Exemples d'actions : connexion, création d'un produit, modification
d'une catégorie, confirmation d'une commande, mouvement de stock.

## 4. Relations entre les tables

  --------------------------------------------------------------------------------
  Table principale  Relation          Table liée                 Explication
  ----------------- ----------------- -------------------------- -----------------
  `categories`      1 --- N           `produits`                 Une catégorie
                                                                 contient
                                                                 plusieurs
                                                                 produits.

  `produits`        1 --- N           `mouvements_stock`         Un produit
                                                                 possède plusieurs
                                                                 mouvements.

  `utilisateurs`    1 --- N           `mouvements_stock`         Un utilisateur
                                                                 enregistre
                                                                 plusieurs
                                                                 mouvements.

  `utilisateurs`    1 --- N           `commandes`                Un client peut
                                                                 passer plusieurs
                                                                 commandes.

  `commandes`       1 --- N           `lignes_commande`          Une commande
                                                                 contient
                                                                 plusieurs lignes.

  `produits`        1 --- N           `lignes_commande`          Un produit peut
                                                                 figurer dans
                                                                 plusieurs
                                                                 commandes.

  `commandes`       1 --- N           `mouvements_stock`         Une commande peut
                                                                 générer plusieurs
                                                                 sorties.

  `utilisateurs`    1 --- N           `parametres_utilisateur`   Un utilisateur
                                                                 possède plusieurs
                                                                 paramètres.

  `utilisateurs`    1 --- N           `journaux_audit`           Un utilisateur
                                                                 peut avoir
                                                                 plusieurs actions
                                                                 journalisées.
  --------------------------------------------------------------------------------

### Schéma relationnel simplifié

``` text
UTILISATEURS
  |--< COMMANDES
  |      |--< LIGNES_COMMANDE >-- PRODUITS
  |      |                         |
  |      |                         |--< MOUVEMENTS_STOCK
  |      |
  |      |--< MOUVEMENTS_STOCK
  |
  |--< MOUVEMENTS_STOCK
  |--< PARAMETRES_UTILISATEUR
  |--< JOURNAUX_AUDIT

CATEGORIES
  |--< PRODUITS
```

## 5. Vues SQL

Les vues permettent de consulter des données calculées sans dupliquer
les informations.

### 5.1 `vue_stock`

Calcule la quantité disponible de chaque produit :

`Stock disponible = Initialisations + Entrées - Sorties`

Exemple d'utilisation :

``` sql
SELECT *
FROM vue_stock
WHERE produit_id = 1;
```

### 5.2 `vue_etat_stock`

Ajoute un état calculé à chaque produit :

  État             Condition
  ---------------- ----------------------------------------
  `rupture`        Quantité disponible \<= 0
  `stock_faible`   Quantité disponible \<= seuil d'alerte
  `disponible`     Quantité disponible \> seuil d'alerte

Exemples :

``` sql
-- Produits en rupture
SELECT *
FROM vue_etat_stock
WHERE etat_stock = 'rupture';

-- Produits en stock faible
SELECT *
FROM vue_etat_stock
WHERE etat_stock = 'stock_faible';
```

### 5.3 `vue_total_commandes`

Calcule le montant total de chaque commande à partir de ses lignes.

``` sql
SELECT *
FROM vue_total_commandes
ORDER BY date_creation DESC;
```

## 6. Index

Les index améliorent les recherches et les jointures les plus
fréquentes.

  ---------------------------------------------------------------------------------
  Index                             Table                   Utilité
  --------------------------------- ----------------------- -----------------------
  `idx_produits_categorie`          `produits`              Filtrer les produits
                                                            par catégorie

  `idx_produits_nom`                `produits`              Rechercher les produits
                                                            par nom

  `idx_mouvements_produit_date`     `mouvements_stock`      Consulter l'historique
                                                            d'un produit

  `idx_mouvements_utilisateur`      `mouvements_stock`      Consulter les
                                                            mouvements d'un
                                                            utilisateur

  `idx_mouvements_type_date`        `mouvements_stock`      Filtrer les mouvements
                                                            par type et date

  `idx_commandes_client`            `commandes`             Consulter les commandes
                                                            d'un client

  `idx_commandes_statut`            `commandes`             Filtrer les commandes
                                                            par statut

  `idx_lignes_commande`             `lignes_commande`       Récupérer les lignes
                                                            d'une commande

  `idx_journaux_utilisateur_date`   `journaux_audit`        Consulter l'activité
                                                            d'un utilisateur

  `idx_initialisation_unique`       `mouvements_stock`      Empêcher plusieurs
                                                            initialisations pour un
                                                            même produit
  ---------------------------------------------------------------------------------

## 7. Déclencheurs SQLite

Le script SQL associé définit des déclencheurs pour certaines règles :

  ------------------------------------------------------------------------
  Déclencheur                          Rôle
  ------------------------------------ -----------------------------------
  `verifier_utilisateur_mouvement`     Vérifie que l'auteur du mouvement
                                       est un administrateur ou un
                                       gestionnaire actif.

  `verifier_produit_mouvement`         Empêche les mouvements sur un
                                       produit inactif ou supprimé.

  `verifier_stock_sortie`              Empêche une sortie supérieure au
                                       stock disponible.

  `verifier_initialisation`            Empêche une deuxième initialisation
                                       du stock.

  `interdire_modification_mouvement`   Empêche la modification d'un
                                       mouvement.

  `interdire_suppression_mouvement`    Empêche la suppression d'un
                                       mouvement.

  `verifier_client_commande`           Vérifie que le propriétaire d'une
                                       nouvelle commande est un client
                                       actif.

  `verifier_ligne_commande`            Vérifie que la commande est
                                       modifiable et que le produit est
                                       actif.

  `actualiser_date_utilisateur`        Actualise la date de modification
                                       d'un utilisateur.

  `actualiser_date_categorie`          Actualise la date de modification
                                       d'une catégorie.

  `actualiser_date_produit`            Actualise la date de modification
                                       d'un produit.

  `actualiser_date_commande`           Actualise la date de modification
                                       d'une commande.
  ------------------------------------------------------------------------

Des déclencheurs complémentaires peuvent protéger les modifications et
suppressions des lignes de commandes confirmées.

**Important :** les déclencheurs ne remplacent pas la logique métier
PHP. La confirmation d'une commande doit être réalisée dans une
transaction unique : vérification des droits, vérification du stock,
changement du statut et création des mouvements de sortie. En cas
d'erreur, toute la transaction doit être annulée.

## 8. Règles de gestion essentielles

1.  Un utilisateur doit être actif pour se connecter.
2.  Un client ne peut accéder qu'à ses propres commandes.
3.  Seuls les utilisateurs autorisés peuvent gérer le catalogue et les
    mouvements.
4.  Un produit doit être associé à une catégorie existante.
5.  Une quantité de mouvement doit être strictement positive.
6.  Le stock disponible ne doit jamais devenir négatif.
7.  Une commande confirmée ne doit pas être modifiée librement.
8.  Une commande confirmée doit produire les mouvements de sortie
    correspondants une seule fois.
9.  Les mouvements de stock constituent l'historique de référence et ne
    doivent pas être supprimés.
10. Les produits et catégories ayant un historique doivent être
    désactivés plutôt que supprimés physiquement.
11. Les contrôles d'autorisation doivent être exécutés côté serveur.
12. Les opérations qui modifient simultanément plusieurs tables doivent
    utiliser une transaction SQLite.

## 9. Configuration SQLite

À exécuter pour chaque connexion à la base :

``` sql
PRAGMA foreign_keys = ON;
PRAGMA busy_timeout = 5000;
```

Le mode WAL peut être activé une fois pour la base :

``` sql
PRAGMA journal_mode = WAL;
```

La configuration `foreign_keys` doit être activée sur chaque connexion
PDO, car elle n'est pas persistante entre les connexions.

## 10. Points d'attention avant la mise en production

-   Définir précisément les transitions autorisées entre les statuts
    d'une commande.
-   Faire de la confirmation de commande une opération atomique et
    idempotente afin d'éviter les doubles sorties de stock.
-   Vérifier les rôles et l'identité du client dans chaque action
    sensible.
-   Ajouter une politique de gestion des retours et des annulations
    après confirmation. Une annulation ne doit pas effacer les
    mouvements déjà enregistrés : elle doit générer des mouvements
    correctifs adaptés.
-   Définir l'unité monétaire utilisée pour les prix.
-   Vérifier que les quantités décimales sont adaptées aux unités
    réellement gérées.
-   Sauvegarder régulièrement le fichier SQLite.
-   Ne jamais exposer le fichier de base de données dans le répertoire
    public du serveur web.

------------------------------------------------------------------------

**Fin du document --- StockManager**
