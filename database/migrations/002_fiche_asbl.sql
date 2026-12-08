-- Étape 2 : exercices comptables, invitations dans l'équipe, modules activés par ASBL

CREATE TABLE exercices (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    asbl_id     INT UNSIGNED NOT NULL,
    libelle     VARCHAR(20) NOT NULL,
    date_debut  DATE NOT NULL,
    date_fin    DATE NOT NULL,
    cloture     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL,
    updated_at  DATETIME NOT NULL,
    UNIQUE KEY uk_exercices_debut (asbl_id, date_debut),
    CONSTRAINT fk_exercices_asbl FOREIGN KEY (asbl_id) REFERENCES asbl (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invitations (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    asbl_id      INT UNSIGNED NOT NULL,
    email        VARCHAR(190) NOT NULL,
    role         ENUM('admin','tresorier','secretaire','lecteur') NOT NULL,
    jeton_hash   CHAR(64) NOT NULL,
    invite_par   INT UNSIGNED NULL,
    expire_le    DATETIME NOT NULL,
    acceptee_le  DATETIME NULL,
    annulee_le   DATETIME NULL,
    created_at   DATETIME NOT NULL,
    UNIQUE KEY uk_invitations_jeton (jeton_hash),
    KEY idx_invitations_email (email),
    KEY idx_invitations_asbl (asbl_id),
    CONSTRAINT fk_invitations_asbl FOREIGN KEY (asbl_id) REFERENCES asbl (id) ON DELETE CASCADE,
    CONSTRAINT fk_invitations_par FOREIGN KEY (invite_par) REFERENCES utilisateurs (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asbl_modules (
    asbl_id     INT UNSIGNED NOT NULL,
    module      VARCHAR(30) NOT NULL,
    statut      ENUM('essai','payant') NOT NULL,
    date_debut  DATE NOT NULL,
    date_fin    DATE NULL,
    created_at  DATETIME NOT NULL,
    updated_at  DATETIME NOT NULL,
    PRIMARY KEY (asbl_id, module),
    CONSTRAINT fk_asbl_modules_asbl FOREIGN KEY (asbl_id) REFERENCES asbl (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
