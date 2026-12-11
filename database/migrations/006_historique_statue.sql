
CREATE TABLE historique_statuts_commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    commande_id INTEGER NOT NULL,

    ancien_statut TEXT,

    nouveau_statut TEXT NOT NULL,

    utilisateur_id INTEGER,

    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (commande_id)
        REFERENCES commandes(id)
        ON DELETE CASCADE,

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id)
        ON DELETE SET NULL,

    CHECK (
        ancien_statut IS NULL OR ancien_statut IN (
            'brouillon',
            'en_attente',
            'confirmee',
            'annulee',
            'livree'
        )
    ),

    CHECK (
        nouveau_statut IN (
            'brouillon',
            'en_attente',
            'confirmee',
            'annulee',
            'livree'
        )
    )
);

CREATE INDEX idx_historique_commande
ON historique_statuts_commandes(commande_id);

CREATE INDEX idx_historique_utilisateur
ON historique_statuts_commandes(utilisateur_id);

CREATE INDEX idx_historique_date
ON historique_statuts_commandes(date_creation);



INSERT INTO historique_statuts_commandes (
    commande_id,
    ancien_statut,
    nouveau_statut,
    utilisateur_id
)
VALUES
    (1, 'brouillon', 'en_attente', 1),
    (1, 'en_attente', 'confirmee', 2),
    (1, 'confirmee', 'livree', 2);


SELECT
    h.id,
    c.reference AS commande,
    h.ancien_statut,
    h.nouveau_statut,
    u.nom AS utilisateur,
    h.date_creation
FROM historique_statuts_commandes h
INNER JOIN commandes c
    ON c.id = h.commande_id
LEFT JOIN utilisateurs u
    ON u.id = h.utilisateur_id
ORDER BY h.date_creation DESC, h.id DESC;
