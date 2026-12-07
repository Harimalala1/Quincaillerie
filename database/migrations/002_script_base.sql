PRAGMA foreign_keys = ON;

-- =========================================================
-- 1. UTILISATEURS
-- =========================================================

CREATE TABLE utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    nom TEXT NOT NULL,
    email TEXT NOT NULL COLLATE NOCASE UNIQUE,
    mot_de_passe TEXT NOT NULL,

    role TEXT NOT NULL DEFAULT 'gestionnaire'
        CHECK (
            role IN (
                'administrateur',
                'gestionnaire',
                'client'
            )
        ),

    actif INTEGER NOT NULL DEFAULT 1
        CHECK (actif IN (0, 1)),

    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);


-- =========================================================
-- 2. CATEGORIES
-- =========================================================

CREATE TABLE categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    nom TEXT NOT NULL COLLATE NOCASE UNIQUE,
    description TEXT,

    actif INTEGER NOT NULL DEFAULT 1
        CHECK (actif IN (0, 1)),

    date_suppression TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);


-- =========================================================
-- 3. PRODUITS
-- =========================================================

CREATE TABLE produits (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    categorie_id INTEGER NOT NULL,

    nom TEXT NOT NULL,
    reference TEXT NOT NULL COLLATE NOCASE UNIQUE,
    description TEXT,

    prix_achat INTEGER NOT NULL DEFAULT 0
        CHECK (prix_achat >= 0),

    prix_vente INTEGER NOT NULL DEFAULT 0
        CHECK (prix_vente >= 0),

    unite TEXT NOT NULL DEFAULT 'piece',

    seuil_alerte REAL NOT NULL DEFAULT 0
        CHECK (seuil_alerte >= 0),

    actif INTEGER NOT NULL DEFAULT 1
        CHECK (actif IN (0, 1)),

    date_suppression TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (categorie_id)
        REFERENCES categories(id)
        ON DELETE RESTRICT
);


-- =========================================================
-- 4. COMMANDES
-- =========================================================

CREATE TABLE commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    client_id INTEGER NOT NULL,

    reference TEXT NOT NULL UNIQUE,

    statut TEXT NOT NULL DEFAULT 'brouillon'
        CHECK (
            statut IN (
                'brouillon',
                'en_attente',
                'confirmee',
                'annulee',
                'livree'
            )
        ),

    commentaire TEXT,

    traitee_par INTEGER,

    date_traitement TEXT,

    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (client_id)
        REFERENCES utilisateurs(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (traitee_par)
        REFERENCES utilisateurs(id)
        ON DELETE RESTRICT
);


-- =========================================================
-- 5. LIGNES DE COMMANDES
-- =========================================================

CREATE TABLE lignes_commande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    commande_id INTEGER NOT NULL,
    produit_id INTEGER NOT NULL,

    quantite REAL NOT NULL
        CHECK (quantite > 0),

    prix_unitaire INTEGER NOT NULL
        CHECK (prix_unitaire >= 0),

    montant_ligne INTEGER NOT NULL
        CHECK (montant_ligne >= 0),

    nom_produit TEXT NOT NULL,

    FOREIGN KEY (commande_id)
        REFERENCES commandes(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (produit_id)
        REFERENCES produits(id)
        ON DELETE RESTRICT,

    UNIQUE (commande_id, produit_id)
);


-- =========================================================
-- 6. MOUVEMENTS DE STOCK
-- =========================================================

CREATE TABLE mouvements_stock (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    produit_id INTEGER NOT NULL,
    utilisateur_id INTEGER NOT NULL,

    commande_id INTEGER,

    type_mouvement TEXT NOT NULL
        CHECK (
            type_mouvement IN (
                'initialisation',
                'entree',
                'sortie'
            )
        ),

    quantite REAL NOT NULL
        CHECK (quantite > 0),

    cout_unitaire INTEGER
        CHECK (
            cout_unitaire IS NULL
            OR cout_unitaire >= 0
        ),

    motif TEXT NOT NULL,

    reference_document TEXT,

    date_mouvement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (produit_id)
        REFERENCES produits(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (commande_id)
        REFERENCES commandes(id)
        ON DELETE RESTRICT
);


-- =========================================================
-- 7. PARAMETRES UTILISATEURS
-- =========================================================

CREATE TABLE parametres_utilisateur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    utilisateur_id INTEGER NOT NULL,

    cle TEXT NOT NULL,
    valeur TEXT,

    date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id)
        ON DELETE CASCADE,

    UNIQUE (utilisateur_id, cle)
);


-- =========================================================
-- 8. JOURNAUX D'AUDIT
-- =========================================================

CREATE TABLE journaux_audit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    utilisateur_id INTEGER,

    action TEXT NOT NULL,
    type_entite TEXT NOT NULL,
    entite_id INTEGER,

    details TEXT,

    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id)
        ON DELETE SET NULL
);


-- =========================================================
-- 9. INDEX
-- =========================================================

CREATE INDEX idx_produits_categorie
    ON produits(categorie_id);

CREATE INDEX idx_produits_nom
    ON produits(nom);

CREATE INDEX idx_mouvements_produit_date
    ON mouvements_stock(produit_id, date_mouvement);

CREATE INDEX idx_mouvements_utilisateur
    ON mouvements_stock(utilisateur_id);

CREATE INDEX idx_mouvements_type_date
    ON mouvements_stock(type_mouvement, date_mouvement);

CREATE INDEX idx_commandes_client
    ON commandes(client_id);

CREATE INDEX idx_commandes_statut
    ON commandes(statut);

CREATE INDEX idx_lignes_commande
    ON lignes_commande(commande_id);

CREATE INDEX idx_journaux_utilisateur_date
    ON journaux_audit(utilisateur_id, date_creation);


-- =========================================================
-- 10. VUE : STOCK DISPONIBLE
-- =========================================================

CREATE VIEW vue_stock AS
SELECT
    p.id AS produit_id,
    p.nom AS nom_produit,
    p.reference,
    p.categorie_id,
    p.seuil_alerte,

    COALESCE(
        SUM(
            CASE
                WHEN m.type_mouvement IN (
                    'initialisation',
                    'entree'
                )
                THEN m.quantite

                WHEN m.type_mouvement = 'sortie'
                THEN -m.quantite

                ELSE 0
            END
        ),
        0
    ) AS quantite_disponible

FROM produits p

LEFT JOIN mouvements_stock m
    ON m.produit_id = p.id

GROUP BY
    p.id,
    p.nom,
    p.reference,
    p.categorie_id,
    p.seuil_alerte;


-- =========================================================
-- 11. VUE : ETAT DU STOCK
-- =========================================================

CREATE VIEW vue_etat_stock AS
SELECT
    s.*,

    CASE
        WHEN s.quantite_disponible <= 0
            THEN 'rupture'

        WHEN s.quantite_disponible <= s.seuil_alerte
            THEN 'stock_faible'

        ELSE 'disponible'
    END AS etat_stock

FROM vue_stock s;


-- =========================================================
-- 12. VUE : TOTAL DES COMMANDES
-- =========================================================

CREATE VIEW vue_total_commandes AS
SELECT
    c.id AS commande_id,
    c.reference,
    c.client_id,
    c.statut,
    c.date_creation,

    COALESCE(
        SUM(l.montant_ligne),
        0
    ) AS montant_total

FROM commandes c

LEFT JOIN lignes_commande l
    ON l.commande_id = c.id

GROUP BY c.id;


-- =========================================================
-- 13. INDEX UNIQUE : INITIALISATION DU STOCK
-- =========================================================

CREATE UNIQUE INDEX idx_initialisation_unique
ON mouvements_stock(produit_id)
WHERE type_mouvement = 'initialisation';


-- =========================================================
-- 14. DECLENCHEURS : SECURITE DES MOUVEMENTS
-- =========================================================

-- Seuls les administrateurs et gestionnaires actifs
-- peuvent effectuer des mouvements.

CREATE TRIGGER verifier_utilisateur_mouvement
BEFORE INSERT ON mouvements_stock

BEGIN

    SELECT CASE
        WHEN NOT EXISTS (
            SELECT 1
            FROM utilisateurs
            WHERE id = NEW.utilisateur_id
              AND actif = 1
              AND role IN (
                  'administrateur',
                  'gestionnaire'
              )
        )
        THEN RAISE(
            ABORT,
            'Utilisateur non autorise'
        )
    END;

END;


-- Interdire les mouvements sur un produit inactif.

CREATE TRIGGER verifier_produit_mouvement
BEFORE INSERT ON mouvements_stock

BEGIN

    SELECT CASE
        WHEN NOT EXISTS (
            SELECT 1
            FROM produits
            WHERE id = NEW.produit_id
              AND actif = 1
              AND date_suppression IS NULL
        )
        THEN RAISE(
            ABORT,
            'Produit inactif ou supprime'
        )
    END;

END;


-- Empêcher une sortie supérieure au stock disponible.

CREATE TRIGGER verifier_stock_sortie
BEFORE INSERT ON mouvements_stock

WHEN NEW.type_mouvement = 'sortie'

BEGIN

    SELECT CASE
        WHEN NEW.quantite > COALESCE(
            (
                SELECT quantite_disponible
                FROM vue_stock
                WHERE produit_id = NEW.produit_id
            ),
            0
        )
        THEN RAISE(
            ABORT,
            'Stock insuffisant'
        )
    END;

END;


-- Une seule initialisation par produit.

CREATE TRIGGER verifier_initialisation
BEFORE INSERT ON mouvements_stock

WHEN NEW.type_mouvement = 'initialisation'

BEGIN

    SELECT CASE
        WHEN EXISTS (
            SELECT 1
            FROM mouvements_stock
            WHERE produit_id = NEW.produit_id
        )
        THEN RAISE(
            ABORT,
            'Stock deja initialise'
        )
    END;

END;


-- Les mouvements sont immuables.
-- Pour corriger une erreur, créer un mouvement inverse.

CREATE TRIGGER interdire_modification_mouvement
BEFORE UPDATE ON mouvements_stock

BEGIN

    SELECT RAISE(
        ABORT,
        'Les mouvements de stock ne peuvent pas etre modifies'
    );

END;


CREATE TRIGGER interdire_suppression_mouvement
BEFORE DELETE ON mouvements_stock

BEGIN

    SELECT RAISE(
        ABORT,
        'Les mouvements de stock ne peuvent pas etre supprimes'
    );

END;


-- =========================================================
-- 15. DECLENCHEURS : SECURITE DES COMMANDES
-- =========================================================

-- Une commande doit appartenir à un client actif.

CREATE TRIGGER verifier_client_commande
BEFORE INSERT ON commandes

BEGIN

    SELECT CASE
        WHEN NOT EXISTS (
            SELECT 1
            FROM utilisateurs
            WHERE id = NEW.client_id
              AND role = 'client'
              AND actif = 1
        )
        THEN RAISE(
            ABORT,
            'Client invalide ou inactif'
        )
    END;

END;


-- Les lignes ne peuvent être ajoutées qu'aux commandes
-- encore en brouillon ou en attente.

CREATE TRIGGER verifier_ligne_commande
BEFORE INSERT ON lignes_commande

BEGIN

    SELECT CASE
        WHEN NOT EXISTS (
            SELECT 1
            FROM commandes
            WHERE id = NEW.commande_id
              AND statut IN (
                  'brouillon',
                  'en_attente'
              )
        )
        THEN RAISE(
            ABORT,
            'Commande non modifiable'
        )
    END;

    SELECT CASE
        WHEN NOT EXISTS (
            SELECT 1
            FROM produits
            WHERE id = NEW.produit_id
              AND actif = 1
              AND date_suppression IS NULL
        )
        THEN RAISE(
            ABORT,
            'Produit indisponible'
        )
    END;

END;


-- =========================================================
-- 16. DECLENCHEURS : DATES DE MODIFICATION
-- =========================================================

CREATE TRIGGER actualiser_date_utilisateur
AFTER UPDATE ON utilisateurs

WHEN NEW.date_modification = OLD.date_modification

BEGIN

    UPDATE utilisateurs
    SET date_modification = CURRENT_TIMESTAMP
    WHERE id = NEW.id;

END;


CREATE TRIGGER actualiser_date_categorie
AFTER UPDATE ON categories

WHEN NEW.date_modification = OLD.date_modification

BEGIN

    UPDATE categories
    SET date_modification = CURRENT_TIMESTAMP
    WHERE id = NEW.id;

END;


CREATE TRIGGER actualiser_date_produit
AFTER UPDATE ON produits

WHEN NEW.date_modification = OLD.date_modification

BEGIN

    UPDATE produits
    SET date_modification = CURRENT_TIMESTAMP
    WHERE id = NEW.id;

END;


CREATE TRIGGER actualiser_date_commande
AFTER UPDATE ON commandes

WHEN NEW.date_modification = OLD.date_modification

BEGIN

    UPDATE commandes
    SET date_modification = CURRENT_TIMESTAMP
    WHERE id = NEW.id;

END;


-- =========================================================
-- FIN DU SCRIPT
-- =========================================================
