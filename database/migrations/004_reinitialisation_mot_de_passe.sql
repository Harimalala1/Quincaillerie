PRAGMA foreign_keys = ON;

-- Jetons de réinitialisation du mot de passe.
-- Le jeton n'est jamais stocké en clair : seule son empreinte SHA-256 est gardée.

CREATE TABLE reinitialisations_mot_de_passe (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    utilisateur_id INTEGER NOT NULL,

    jeton_hash TEXT NOT NULL UNIQUE,

    expires_at TEXT NOT NULL,
    utilise_at TEXT,

    ip TEXT,

    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id)
        ON DELETE CASCADE
);

CREATE INDEX idx_reinit_utilisateur_date
    ON reinitialisations_mot_de_passe(utilisateur_id, date_creation);
