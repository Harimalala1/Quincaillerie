#  Documentation de la Base de Données — SoaBat

> **Fichier SQLite :** `stockmanager.sqlite`  
> **Stack technique :** PHP, FlightPHP, SQLite

---

##  Sommaire
1. [Présentation générale](#1-présentation-générale)
2. [Gestion des rôles et sécurité](#2-gestion-des-rôles-et-sécurité)
3. [Dictionnaire des tables](#3-dictionnaire-des-tables)
4. [Relations et schéma d'architecture](#4-relations-et-schéma-darchitecture)
5. [Vues SQL](#5-vues-sql)
6. [Index d'optimisation](#6-index-doptimisation)
7. [Déclencheurs (Triggers SQLite)](#7-déclencheurs-triggers-sqlite)
8. [Règles de gestion essentielles](#8-règles-de-gestion-essentielles)
9. [Configuration SQLite recommandée](#9-configuration-sqlite-recommandée)
10. [Checklist avant mise en production](#10-checklist-avant-mise-en-production)

---

## 1. Présentation générale

La base de données `SoaBat.sqlite` est conçue pour piloter une application complète de gestion de stock et de prise de commandes. Elle couvre les périmètres fonctionnels suivants :

* **Utilisateurs & Sécurité :** Gestion des comptes, des rôles et des préférences personnelles.
* **Catalogue :** Organisation des produits par catégories et rattachement aux fournisseurs.
* **Logistique :** Suivi rigoureux des entrées et sorties de stock.
* **Ventes :** Traitement du cycle de vie des commandes clients.
* **Traçabilité :** Journalisation (audit) des actions critiques.

>  **Principe fondamental (Event Sourcing léger) :**  
> Le stock disponible n'est **jamais** stocké en dur dans la table `produits`. Il est **calculé dynamiquement** à partir de l'historique des mouvements (`mouvements_stock`) via des vues SQL, garantissant ainsi l'absence totale d'incohérence entre le stock théorique et le stock réel.

---

## 2. Gestion des rôles et sécurité

La table `utilisateurs` s'appuie sur trois profils d'accès distincts :

| Rôle | Périmètre et responsabilités principales |
| :--- | :--- |
| `administrateur` | Accès complet : gestion des utilisateurs, du catalogue (produits/catégories/fournisseurs), du stock et consultation des rapports. |
| `gestionnaire` | Accès opérationnel : gestion du catalogue, enregistrement des mouvements de stock et traitement des commandes clients. |
| `client` | Accès restreint : consultation du catalogue actif, création et suivi de ses propres commandes. |

>  **Exigence de sécurité :** Les contrôles d'autorisation doivent impérativement être vérifiés côté serveur (dans les contrôleurs ou middlewares FlightPHP). Masquer un élément d'interface dans le HTML ne constitue pas une sécurité.

---

## 3. Dictionnaire des tables

La base de données s'articule autour de **9 tables** principales :

1. [`utilisateurs`](#31-utilisateurs)
2. [`categories`](#32-categories)
3. [`fournisseurs`](#33-fournisseurs)
4. [`produits`](#34-produits)
5. [`commandes`](#35-commandes)
6. [`lignes_commande`](#36-lignes_commande)
7. [`mouvements_stock`](#37-mouvements_stock)
8. [`parametres_utilisateur`](#38-parametres_utilisateur)
9. [`journaux_audit`](#39-journaux_audit)

---

### 3.1 `utilisateurs`
*Stocke les comptes de l'ensemble des acteurs de l'application.*

| Champ | Type | Contraintes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | `PK`, `AUTOINCREMENT` | Identifiant unique de l'utilisateur |
| `nom` | `TEXT` | `NOT NULL` | Nom complet |
| `telephone` | `TEXT` | `NULL` | Numéro de téléphone |
| `adresse` | `TEXT` | `NULL` | Adresse postale par défaut |
| `email` | `TEXT` | `NOT NULL`, `UNIQUE`, `COLLATE NOCASE` | Adresse email (identifiant de connexion) |
| `mot_de_passe` | `TEXT` | `NOT NULL` | Hash sécurisé généré via `password_hash()` |
| `role` | `TEXT` | `NOT NULL`, `DEFAULT 'gestionnaire'`, `CHECK` | Valeurs : `administrateur`, `gestionnaire`, `client` |
| `actif` | `INTEGER` | `NOT NULL`, `DEFAULT 1`, `CHECK (0, 1)` | Statut du compte (`1` = actif, `0` = désactivé) |
| `date_creation` | `TEXT` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Date de création du compte |
| `date_modification` | `TEXT` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Date de dernière mise à jour |

**Règles métier :**
* **Unicité insensible à la casse :** L'adresse email doit être unique quelle que soit la casse (`COLLATE NOCASE`).
* **Sécurité :** Aucun mot de passe en clair ne doit transiter ou être stocké. Un compte avec `actif = 0` se voit refuser la connexion.
* **Inscription publique :** Attribue systématiquement le rôle `client`. La création d'un `administrateur` doit passer par une procédure interne protégée.

---

### 3.2 `categories`
*Permet de classifier les produits du catalogue.*

| Champ | Type | Contraintes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | `PK`, `AUTOINCREMENT` | Identifiant unique de la catégorie |
| `nom` | `TEXT` | `NOT NULL`, `UNIQUE`, `COLLATE NOCASE` | Libellé de la catégorie |
| `description` | `TEXT` | `NULL` | Description détaillée |
| `actif` | `INTEGER` | `NOT NULL`, `DEFAULT 1`, `CHECK (0, 1)` | Visibilité de la catégorie (`1` = active) |
| `date_suppression` | `TEXT` | `NULL` | Horodatage de suppression logique (Soft Delete) |
| `date_creation` | `TEXT` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Date de création |
| `date_modification` | `TEXT` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Date de dernière mise à jour |

**Règles métier :**
* Une catégorie liée à des produits existants ne peut pas être supprimée physiquement (utilisation de la désactivation ou suppression logique).
* Une catégorie inactive/supprimée est masquée lors de la création de nouveaux produits, mais reste visible sur les produits historiques.

---

### 3.3 `fournisseurs`
*Référentiel des partenaires auprès desquels le magasin s'approvisionne.*

| Champ | Type | Contraintes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | `PK`, `AUTOINCREMENT` | Identifiant unique du fournisseur |
| `nom` | `TEXT` | `NOT NULL` | Raison sociale ou nom du fournisseur |
| `telephone` | `TEXT` | `NULL` | Contact téléphonique |
| `email` | `TEXT` | `NULL` | Email de contact |
| `adresse` | `TEXT` | `NULL` | Adresse physique |
| `description` | `TEXT` | `NULL` | Notes ou conditions commerciales |
| `actif` | `INTEGER` | `NOT NULL`, `DEFAULT 1`, `CHECK (0, 1)` | Statut du fournisseur (`1` = actif) |
| `date_suppression` | `TEXT` | `NULL` | Horodatage de suppression logique |
| `date_creation` | `TEXT` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Date de création |
| `date_modification` | `TEXT` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Date de dernière mise à jour |

**Règles métier :**
* **Intégrité historique :** Un fournisseur associé à des produits doit être désactivé plutôt que supprimé.
* **Association facultative :** Un produit peut exister sans fournisseur renseigné (`fournisseur_id` nullable). Un fournisseur inactif ne peut pas être lié à un nouveau produit.

---

### 3.4 `produits`
*Contient les fiches articles du catalogue.*

| Champ | Type | Contraintes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | `PK`, `AUTOINCREMENT` | Identifiant unique du produit |
| `categorie_id` | `INTEGER` | `NOT NULL`, `FK` | Référence vers `categories(id)` |
| `fournisseur_id` | `INTEGER` | `NULL`, `FK` | Référence vers `fournisseurs(id)` (facultatif) |
| `nom` | `TEXT` | `NOT NULL` | Désignation commerciale du produit |
| `reference` | `TEXT` | `NOT NULL`, `UNIQUE`, `COLLATE NOCASE` | Code article unique (SKU) |
| `description` | `TEXT` | `NULL` | Caractéristiques du produit |
| `prix_achat` | `INTEGER` | `NOT NULL`, `DEFAULT 0`, `CHECK (>= 0)` | Prix d'achat unitaire (en unité entière) |
| `prix_vente` | `INTEGER` | `NOT NULL`, `DEFAULT 0`, `CHECK (>= 0)` | Prix de vente unitaire (en unité entière) |
| `unite` | `TEXT` | `NOT NULL`, `DEFAULT 'piece'` | Unité de mesure (`piece`, `kg`, `litre`, etc.) |
| `seuil_alerte` | `REAL` | `NOT NULL`, `DEFAULT 0`, `CHECK (>= 0)` | Seuil déclenchant une alerte de stock faible |
| `actif` | `INTEGER` | `NOT NULL`, `DEFAULT 1`, `CHECK (0, 1)` | Statut du produit au catalogue |
| `date_suppression` | `TEXT` | `NULL` | Horodatage de suppression logique |
| `date_creation` | `TEXT` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Date de création |
| `date_modification` | `TEXT` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Date de dernière mise à jour |

* **Clés étrangères :** `categorie_id` et `fournisseur_id` sont configurés avec `ON DELETE RESTRICT`.
* **Règles métier :**
  * Les prix sont stockés sous forme d'entiers (ex: Ariary, centimes d'Euro) pour éviter les erreurs d'arrondi en virgule flottante.
  * Tout produit ayant un historique (mouvement ou commande) ne peut être supprimé physiquement.
  * La quantité en stock est déléguée à la vue `vue_stock`.

---

### 3.5 `commandes`
*Enregistre l'en-tête des commandes passées par les clients.*

| Champ | Type | Contraintes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | `PK`, `AUTOINCREMENT` | Identifiant interne de la commande |
| `client_id` | `INTEGER` | `NOT NULL`, `FK` | Référence vers `utilisateurs(id)` (rôle `client`) |
| `reference` | `TEXT` | `NOT NULL`, `UNIQUE` | Numéro de commande lisible (ex: `CMD-2026-001`) |
| `statut` | `TEXT` | `NOT NULL`, `DEFAULT 'brouillon'`, `CHECK` | État d'avancement de la commande |
| `commentaire` | `TEXT` | `NULL` | Instructions client ou note interne |
| `telephone_contact` | `TEXT` | `NULL` | Téléphone figé au moment de la commande |
| `adresse_livraison` | `TEXT` | `NULL` | Adresse de livraison figée pour la commande |
| `traitee_par` | `INTEGER` | `NULL`, `FK` | Référence vers `utilisateurs(id)` (gestionnaire/admin) |
| `date_traitement` | `TEXT` | `NULL` | Horodatage de validation/traitement |
| `date_creation` | `TEXT` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Date de création |
| `date_modification` | `TEXT` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Date de dernière mise à jour |

* **Clés étrangères :** `client_id` et `traitee_par` utilisent `ON DELETE RESTRICT`.

#### Cycle de vie des statuts (`statut`)
| Statut | Description et impact |
| :--- | :--- |
| `brouillon` | Panier en cours de constitution par le client. |
| `en_attente` | Commande validée par le client, en attente de prise en charge. |
| `confirmee` | Commande acceptée par l'équipe *(n'impacte pas encore le stock physique)*. |
| `livree` | Commande remise au client *(déclenche la sortie de stock)*. |
| `annulee` | Commande abandonnée ou rejetée. |

**Règles métier :**
* **Transaction atomique de livraison :** Le passage au statut `livree` et la génération des sorties dans `mouvements_stock` doivent s'exécuter dans une **transaction SQLite unique**.
* **Données figées :** Les coordonnées de livraison sont copiées dans la commande afin de préserver l'historique si le client modifie son profil ultérieurement.

---

### 3.6 `lignes_commande`
*Détaille les articles et quantités associés à une commande.*

| Champ | Type | Contraintes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | `PK`, `AUTOINCREMENT` | Identifiant de la ligne |
| `commande_id` | `INTEGER` | `NOT NULL`, `FK` | Référence vers `commandes(id)` |
| `produit_id` | `INTEGER` | `NOT NULL`, `FK` | Référence vers `produits(id)` |
| `quantite` | `REAL` | `NOT NULL`, `CHECK (> 0)` | Quantité commandée |
| `prix_unitaire` | `INTEGER` | `NOT NULL`, `CHECK (>= 0)` | Prix unitaire figé au moment de l'achat |
| `montant_ligne` | `INTEGER` | `NOT NULL`, `CHECK (>= 0)` | Sous-total calculé : `arrondi(quantite * prix_unitaire)` |
| `nom_produit` | `TEXT` | `NOT NULL` | Libellé du produit figé pour l'historique |

* **Clés étrangères :** `commande_id` et `produit_id` sont configurés avec `ON DELETE RESTRICT`.
* **Contrainte d'unicité :** `UNIQUE (commande_id, produit_id)` — Un même produit ne peut figurer que sur une seule ligne par commande (on incrémente la quantité en cas d'ajout).

---

### 3.7 `mouvements_stock`
*Journal immuable de tous les flux physiques de marchandises.*

| Champ | Type | Contraintes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | `PK`, `AUTOINCREMENT` | Identifiant du mouvement |
| `produit_id` | `INTEGER` | `NOT NULL`, `FK` | Référence vers `produits(id)` |
| `utilisateur_id` | `INTEGER` | `NOT NULL`, `FK` | Référence vers `utilisateurs(id)` (opérateur) |
| `commande_id` | `INTEGER` | `NULL`, `FK` | Référence vers `commandes(id)` (si lié à une livraison) |
| `type_mouvement` | `TEXT` | `NOT NULL`, `CHECK` | Valeurs : `initialisation`, `entree`, `sortie` |
| `quantite` | `REAL` | `NOT NULL`, `CHECK (> 0)` | Quantité déplacée (toujours strictement positive) |
| `cout_unitaire` | `INTEGER` | `NULL`, `CHECK (>= 0)` | Valorisation unitaire du mouvement |
| `motif` | `TEXT` | `NOT NULL` | Justification du mouvement (ex: *Réception fournisseur*) |
| `reference_document` | `TEXT` | `NULL` | Numéro de bon de livraison, facture, etc. |
| `date_mouvement` | `TEXT` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Date réelle de l'opération physique |
| `date_creation` | `TEXT` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Date de saisie informatique |

* **Clés étrangères :** `produit_id`, `utilisateur_id` et `commande_id` utilisent `ON DELETE RESTRICT`.

#### Types de mouvements
| Type | Impact sur le stock | Règle spécifique |
| :--- | :--- | :--- |
| `initialisation` | `+ quantite` | Autorisé **une seule fois** par produit (stock de départ). |
| `entree` | `+ quantite` | Réapprovisionnement ou retour client. |
| `sortie` | `- quantite` | Livraison commande, perte ou casse. Ne peut rendre le stock `< 0`. |

>  **Immuabilité comptable :** Un mouvement validé ne doit **jamais** être modifié ni supprimé. En cas d'erreur de saisie, il faut enregistrer un mouvement inverse compensatoire.

---

### 3.8 `parametres_utilisateur`
*Stocke les préférences d'interface et de configuration par utilisateur.*

| Champ | Type | Contraintes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | `PK`, `AUTOINCREMENT` | Identifiant du paramètre |
| `utilisateur_id` | `INTEGER` | `NOT NULL`, `FK` | Référence vers `utilisateurs(id)` (`ON DELETE CASCADE`) |
| `cle` | `TEXT` | `NOT NULL` | Nom de la préférence (ex: `theme`, `langue`) |
| `valeur` | `TEXT` | `NULL` | Valeur associée (ex: `sombre`, `fr`) |
| `date_modification` | `TEXT` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Date de dernière modification |

* **Contrainte d'unicité :** `UNIQUE (utilisateur_id, cle)` — Une seule valeur par clé pour un utilisateur donné.

---

### 3.9 `journaux_audit`
*Trace les événements sensibles pour la sécurité et le débogage.*

| Champ | Type | Contraintes | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INTEGER` | `PK`, `AUTOINCREMENT` | Identifiant du log |
| `utilisateur_id` | `INTEGER` | `NULL`, `FK` | Auteur de l'action (`ON DELETE SET NULL`) |
| `action` | `TEXT` | `NOT NULL` | Type d'opération (ex: `CONNEXION`, `LIVRAISON_COMMANDE`) |
| `type_entite` | `TEXT` | `NOT NULL` | Table ou objet impacté (ex: `produit`, `commande`) |
| `entite_id` | `INTEGER` | `NULL` | ID de l'enregistrement concerné |
| `details` | `TEXT` | `NULL` | Données contextuelles (JSON ou texte descriptif) |
| `date_creation` | `TEXT` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Horodatage de l'événement |

---

## 4. Relations et schéma d'architecture

### Matrice des cardinalités
| Table parente | Cardinalité | Table enfant | Description de la relation |
| :--- | :---: | :--- | :--- |
| `categories` | `1 ── N` | `produits` | Une catégorie regroupe plusieurs produits. |
| `fournisseurs` | `1 ── N` | `produits` | Un fournisseur approvisionne plusieurs produits. |
| `produits` | `1 ── N` | `mouvements_stock` | Un produit fait l'objet de multiples mouvements. |
| `produits` | `1 ── N` | `lignes_commande` | Un produit peut être commandé plusieurs fois. |
| `utilisateurs` | `1 ── N` | `commandes` | Un client passe plusieurs commandes. |
| `utilisateurs` | `1 ── N` | `mouvements_stock` | Un gestionnaire saisit plusieurs mouvements. |
| `utilisateurs` | `1 ── N` | `parametres_utilisateur` | Un utilisateur dispose de plusieurs préférences. |
| `utilisateurs` | `1 ── N` | `journaux_audit` | Un utilisateur génère plusieurs entrées d'audit. |
| `commandes` | `1 ── N` | `lignes_commande` | Une commande se compose de plusieurs lignes. |
| `commandes` | `1 ── N` | `mouvements_stock` | Une commande livrée génère plusieurs sorties de stock. |

### Diagramme relationnel (ERD ASCII)

```text
CATEGORIES ──────< PRODUITS >────── FOURNISSEURS
                      │  │
       ┌──────────────┘  └──────────────┐
       ▼                                ▼
LIGNES_COMMANDE >─── COMMANDES ───> MOUVEMENTS_STOCK
                         │                  ▲
                         ▼                  │
                   UTILISATEURS ────────────┘
                    │        │
                    ▼        ▼
   PARAMETRES_UTILISATEUR   JOURNAUX_AUDIT
```

---

## 5. Vues SQL

Les vues permettent d'encapsuler les calculs complexes et d'offrir une lecture directe des indicateurs métiers.

### 5.1 `vue_stock`
Calcule en temps réel le stock physique disponible par produit selon la formule :  
$$\text{Stock disponible} = \sum \text{Initialisations} + \sum \text{Entrées} - \sum \text{Sorties}$$

```sql
SELECT * FROM vue_stock WHERE produit_id = 1;
```

### 5.2 `vue_etat_stock`
Évalue le niveau de criticité du stock de chaque article par rapport à son `seuil_alerte` :

| État calculé (`etat_stock`) | Règle de déclenchement |
| :--- | :--- |
| `rupture` | $\text{Quantité disponible} \le 0$ |
| `stock_faible` | $0 < \text{Quantité disponible} \le \text{seuil\_alerte}$ |
| `disponible` | $\text{Quantité disponible} > \text{seuil\_alerte}$ |

```sql
-- Lister les produits à réapprovisionner d'urgence
SELECT * FROM vue_etat_stock WHERE etat_stock IN ('rupture', 'stock_faible');
```

### 5.3 `vue_total_commandes`
Agrège les `montant_ligne` pour fournir le montant global de chaque commande.

```sql
SELECT * FROM vue_total_commandes ORDER BY date_creation DESC;
```

---

## 6. Index d'optimisation

Des index ciblés garantissent des temps de réponse rapides sur les recherches, filtres et jointures fréquentes :

| Nom de l'index | Table cible | Objectif d'optimisation |
| :--- | :--- | :--- |
| `idx_produits_categorie` | `produits` | Filtrage du catalogue par catégorie |
| `idx_produits_nom` | `produits` | Recherche textuelle par nom de produit |
| `idx_produits_fournisseur` | `produits` | Filtrage des produits par fournisseur |
| `idx_mouvements_produit_date` | `mouvements_stock` | Affichage chronologique de la fiche de stock d'un produit |
| `idx_mouvements_utilisateur` | `mouvements_stock` | Audit des mouvements saisis par un opérateur |
| `idx_mouvements_type_date` | `mouvements_stock` | Rapports d'entrées/sorties sur une période |
| `idx_initialisation_unique` | `mouvements_stock` | Garantie d'unicité du mouvement d'initialisation par produit |
| `idx_commandes_client` | `commandes` | Affichage de l'historique d'achat d'un client |
| `idx_commandes_statut` | `commandes` | Filtrage du tableau de bord des commandes par statut |
| `idx_lignes_commande` | `lignes_commande` | Chargement rapide du détail d'une commande |
| `idx_journaux_utilisateur_date` | `journaux_audit` | Consultation chronologique des logs d'un utilisateur |

---

## 7. Déclencheurs (Triggers SQLite)

Des triggers assurent l'intégrité des données au niveau même du moteur SQLite :

### Sécurité & Intégrité des flux
* **`verifier_utilisateur_mouvement` :** Bloque tout mouvement si l'auteur n'est pas un `administrateur` ou `gestionnaire` actif.
* **`verifier_produit_mouvement` :** Interdit les mouvements sur un produit désactivé ou supprimé logiquement.
* **`verifier_stock_sortie` :** Empêche toute sortie de stock supérieure au stock disponible actuel.
* **`verifier_initialisation` :** Bloque l'ajout d'une seconde initialisation sur un produit déjà initialisé.
* **`interdire_modification_mouvement` & `interdire_suppression_mouvement` :** Garantissent l'immuabilité de l'historique de stock.

### Contrôle des commandes
* **`verifier_client_commande` :** S'assure que le créateur d'une commande possède bien le rôle `client` et un compte actif.
* **`verifier_ligne_commande` :** Vérifie que la commande est encore modifiable et que le produit commandé est actif.

### Automatisation des horodatages
* **`actualiser_date_[entite]` :** Met automatiquement à jour le champ `date_modification` lors d'un `UPDATE` sur les tables `utilisateurs`, `categories`, `fournisseurs`, `produits` et `commandes`.

>  **Complémentarité PHP / SQLite :** Les triggers protègent la base contre les incohérences brutes, mais ne remplacent pas la logique métier applicative. Les transitions de statuts (ex: empêcher de repasser une commande `livree` en `brouillon`) et l'atomicité des transactions doivent être gérées dans les services PHP.

---

## 8. Règles de gestion essentielles

1. **Authentification :** Seuls les utilisateurs avec `actif = 1` peuvent ouvrir une session.
2. **Confidentialité :** Un client n'a accès en lecture qu'aux commandes dont il est propriétaire (`client_id`).
3. **Habilitations :** La gestion du catalogue et des mouvements est strictement réservée aux rôles `administrateur` et `gestionnaire`.
4. **Rattachement :** Tout produit doit obligatoirement appartenir à une catégorie valide.
5. **Positivité :** Les quantités saisies dans `mouvements_stock` et `lignes_commande` doivent être `> 0`.
6. **Stock positif :** Le solde disponible d'un produit ne peut jamais être négatif.
7. **Verrouillage commande :** Une fois confirmée ou livrée, une commande n'est plus librement modifiable.
8. **Déstockage différé :** La confirmation d'une commande réserve intentionnellement le traitement sans impacter le stock ; seule la **livraison** décrémente le stock.
9. **Atomicité :** La livraison d'une commande (changement de statut + création des mouvements de sortie) s'exécute dans une transaction unique (tout ou rien).
10. **Traçabilité :** L'historique `mouvements_stock` est inaltérable (pas de `UPDATE` ni de `DELETE`).
11. **Archivage logique :** Les entités liées à un historique (`produits`, `categories`, `fournisseurs`) sont désactivées (`actif = 0`) et non supprimées.
12. **Sécurité serveur :** Toutes les règles de droits sont validées côté backend PHP.
13. **Intégrité multi-tables :** Toute opération impactant plusieurs tables simultanément utilise `BEGIN TRANSACTION` / `COMMIT` / `ROLLBACK`.

---

## 9. Configuration SQLite recommandée

### À exécuter à chaque ouverture de connexion PDO (PHP)
```sql
PRAGMA foreign_keys = ON;     -- Active l'application stricte des clés étrangères (désactivé par défaut dans SQLite)
PRAGMA busy_timeout = 5000;   -- Attend jusqu'à 5 secondes avant de lever une erreur de verrouillage (database is locked)
```

### À exécuter une seule fois lors de l'initialisation de la base
```sql
PRAGMA journal_mode = WAL;    -- Active le Write-Ahead Logging pour améliorer la concurrence lecture/écriture
```

---

## 10. Checklist avant mise en production

- [ ] **Machine à états :** Verrouiller toutes les transitions de statuts autorisées pour les commandes dans le code PHP.
- [ ] **Idempotence :** Garantir qu'une double soumission de livraison ne génère pas de double sortie de stock.
- [ ] **Gestion des retours :** Prévoir un processus d'annulation post-livraison générant des mouvements d'entrée correctifs (sans effacer l'historique).
- [ ] **Cohérence monétaire :** Documenter et afficher clairement l'unité monétaire retenue dans l'interface utilisateur.
- [ ] **Précision des quantités :** Valider que les règles d'arrondi (`REAL`) correspondent aux unités physiques gérées (pièces entières vs poids/volumes décimaux).
- [ ] **Sécurité système :** Placer le fichier `SoaBat.sqlite` **en dehors** du dossier public (`public/` ou `www/`) du serveur web pour empêcher son téléchargement direct.
- [ ] **Stratégie de sauvegarde :** Automatiser des sauvegardes régulières à chaud du fichier SQLite (via l'API de backup SQLite ou `.backup`).

---
*Document généré et structuré pour le projet **SoaBat**.*