PRAGMA foreign_keys = ON;

-- Suivi de la vérification de l'adresse e-mail.
ALTER TABLE utilisateurs ADD COLUMN email_verified_at TEXT;

-- Les comptes déjà présents sont considérés comme vérifiés.
UPDATE utilisateurs SET email_verified_at = CURRENT_TIMESTAMP;

-- Jetons de vérification : vérification initiale et changement d'adresse.
-- Le jeton n'est jamais stocké en clair : seule son empreinte SHA-256 est gardée.
-- Pour un changement d'adresse, "email" contient la nouvelle adresse en attente.
-- L'ancienne adresse reste dans utilisateurs.email jusqu'à la confirmation.

CREATE TABLE verifications_email (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    utilisateur_id INTEGER NOT NULL,

    email TEXT NOT NULL COLLATE NOCASE,

    jeton_hash TEXT NOT NULL UNIQUE,

    expires_at TEXT NOT NULL,
    utilise_at TEXT,

    ip TEXT,

    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id)
        ON DELETE CASCADE
);

CREATE INDEX idx_verif_email_utilisateur_date
    ON verifications_email(utilisateur_id, date_creation);
