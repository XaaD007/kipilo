-- Étape 5 : import CSV (modèles de correspondance, imports, lignes analysées)

CREATE TABLE modeles_import (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    asbl_id          INT UNSIGNED NULL,
    type             ENUM('membres','operations') NOT NULL,
    nom              VARCHAR(100) NOT NULL,
    correspondances  TEXT NOT NULL,
    created_at       DATETIME NOT NULL,
    updated_at       DATETIME NOT NULL,
    KEY idx_modeles_asbl (asbl_id, type),
    CONSTRAINT fk_modeles_asbl FOREIGN KEY (asbl_id) REFERENCES asbl (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE imports (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    asbl_id           INT UNSIGNED NOT NULL,
    type              ENUM('membres','operations') NOT NULL,
    nom_fichier       VARCHAR(255) NOT NULL,
    empreinte_sha256  CHAR(64) NOT NULL,
    separateur        VARCHAR(5) NOT NULL,
    encodage          VARCHAR(20) NOT NULL,
    entetes           TEXT NOT NULL,
    correspondances   TEXT NULL,
    statut            ENUM('apercu','valide','annule') NOT NULL DEFAULT 'apercu',
    nb_lignes         INT UNSIGNED NOT NULL DEFAULT 0,
    nb_nouveaux       INT UNSIGNED NOT NULL DEFAULT 0,
    nb_doublons       INT UNSIGNED NOT NULL DEFAULT 0,
    nb_erreurs        INT UNSIGNED NOT NULL DEFAULT 0,
    created_by        INT UNSIGNED NULL,
    created_at        DATETIME NOT NULL,
    valide_le         DATETIME NULL,
    KEY idx_imports_asbl (asbl_id, created_at),
    KEY idx_imports_empreinte (asbl_id, empreinte_sha256),
    CONSTRAINT fk_imports_asbl FOREIGN KEY (asbl_id) REFERENCES asbl (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE import_lignes (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    import_id     INT UNSIGNED NOT NULL,
    numero_ligne  INT UNSIGNED NOT NULL,
    brut          TEXT NOT NULL,
    donnees       TEXT NULL,
    statut        ENUM('a_analyser','nouveau','doublon','erreur') NOT NULL DEFAULT 'a_analyser',
    message       VARCHAR(255) NULL,
    cible_id      INT UNSIGNED NULL,
    KEY idx_lignes_import (import_id, statut),
    CONSTRAINT fk_lignes_import FOREIGN KEY (import_id) REFERENCES imports (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
