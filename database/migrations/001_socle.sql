-- Étape 1 : socle (utilisateurs, ASBL, rôles, jetons, tentatives, journal d'audit)
-- Règle : chaque instruction se termine par un point-virgule en fin de ligne.

CREATE TABLE utilisateurs (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email               VARCHAR(190) NOT NULL,
    mot_de_passe_hash   VARCHAR(255) NOT NULL,
    prenom              VARCHAR(100) NOT NULL,
    nom                 VARCHAR(100) NOT NULL,
    email_confirme_le   DATETIME NULL,
    actif               TINYINT(1) NOT NULL DEFAULT 1,
    super_admin         TINYINT(1) NOT NULL DEFAULT 0,
    derniere_connexion  DATETIME NULL,
    created_at          DATETIME NOT NULL,
    updated_at          DATETIME NOT NULL,
    UNIQUE KEY uk_utilisateurs_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asbl (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    denomination         VARCHAR(200) NOT NULL,
    numero_entreprise    VARCHAR(20) NULL,
    siege_rue            VARCHAR(200) NULL,
    siege_code_postal    VARCHAR(10) NULL,
    siege_localite       VARCHAR(100) NULL,
    siege_pays           CHAR(2) NOT NULL DEFAULT 'BE',
    email                VARCHAR(190) NULL,
    iban                 VARCHAR(34) NULL,
    statut_tva           ENUM('non_assujettie','exemptee_art44','franchise','assujettie') NOT NULL DEFAULT 'non_assujettie',
    agreee_dons          TINYINT(1) NOT NULL DEFAULT 0,
    exercice_debut_mois  TINYINT UNSIGNED NOT NULL DEFAULT 1,
    exercice_debut_jour  TINYINT UNSIGNED NOT NULL DEFAULT 1,
    suspendue            TINYINT(1) NOT NULL DEFAULT 0,
    created_at           DATETIME NOT NULL,
    updated_at           DATETIME NOT NULL,
    UNIQUE KEY uk_asbl_numero_entreprise (numero_entreprise)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE utilisateur_asbl (
    utilisateur_id  INT UNSIGNED NOT NULL,
    asbl_id         INT UNSIGNED NOT NULL,
    role            ENUM('admin','tresorier','secretaire','lecteur') NOT NULL,
    created_at      DATETIME NOT NULL,
    PRIMARY KEY (utilisateur_id, asbl_id),
    KEY idx_utilisateur_asbl_asbl (asbl_id),
    CONSTRAINT fk_ua_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id) ON DELETE CASCADE,
    CONSTRAINT fk_ua_asbl FOREIGN KEY (asbl_id) REFERENCES asbl (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jetons (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id  INT UNSIGNED NOT NULL,
    type            ENUM('confirmation','mot_de_passe') NOT NULL,
    jeton_hash      CHAR(64) NOT NULL,
    expire_le       DATETIME NOT NULL,
    utilise_le      DATETIME NULL,
    created_at      DATETIME NOT NULL,
    UNIQUE KEY uk_jetons_hash (jeton_hash),
    KEY idx_jetons_utilisateur (utilisateur_id, type),
    CONSTRAINT fk_jetons_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tentatives_connexion (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    type        ENUM('connexion','inscription','mot_de_passe') NOT NULL,
    email       VARCHAR(190) NOT NULL,
    ip          VARCHAR(45) NOT NULL,
    reussie     TINYINT(1) NOT NULL,
    created_at  DATETIME NOT NULL,
    KEY idx_tentatives_email (type, email, created_at),
    KEY idx_tentatives_ip (type, ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE journal_audit (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    asbl_id         INT UNSIGNED NULL,
    utilisateur_id  INT UNSIGNED NULL,
    action          VARCHAR(100) NOT NULL,
    table_cible     VARCHAR(64) NULL,
    cible_id        INT UNSIGNED NULL,
    details         TEXT NULL,
    ip              VARCHAR(45) NOT NULL,
    created_at      DATETIME NOT NULL,
    KEY idx_audit_asbl (asbl_id, created_at),
    KEY idx_audit_utilisateur (utilisateur_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
