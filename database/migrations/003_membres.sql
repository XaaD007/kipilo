-- Étape 3 : personnes, catégories de membres, membres (registre légal, CSA art. 9:3), cotisations

CREATE TABLE personnes (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    asbl_id          INT UNSIGNED NOT NULL,
    type             ENUM('physique','morale') NOT NULL DEFAULT 'physique',
    nom              VARCHAR(100) NULL,
    prenom           VARCHAR(100) NULL,
    denomination     VARCHAR(200) NULL,
    forme_legale     VARCHAR(50) NULL,
    rue              VARCHAR(200) NULL,
    code_postal      VARCHAR(10) NULL,
    localite         VARCHAR(100) NULL,
    pays             CHAR(2) NOT NULL DEFAULT 'BE',
    email            VARCHAR(190) NULL,
    telephone        VARCHAR(30) NULL,
    date_naissance   DATE NULL,
    notes            TEXT NULL,
    created_at       DATETIME NOT NULL,
    updated_at       DATETIME NOT NULL,
    KEY idx_personnes_nom (asbl_id, nom, prenom),
    KEY idx_personnes_email (asbl_id, email),
    CONSTRAINT fk_personnes_asbl FOREIGN KEY (asbl_id) REFERENCES asbl (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories_membre (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    asbl_id          INT UNSIGNED NOT NULL,
    libelle          VARCHAR(100) NOT NULL,
    membre_effectif  TINYINT(1) NOT NULL,
    actif            TINYINT(1) NOT NULL DEFAULT 1,
    created_at       DATETIME NOT NULL,
    updated_at       DATETIME NOT NULL,
    UNIQUE KEY uk_categories_libelle (asbl_id, libelle),
    CONSTRAINT fk_categories_asbl FOREIGN KEY (asbl_id) REFERENCES asbl (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE membres (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    asbl_id              INT UNSIGNED NOT NULL,
    personne_id          INT UNSIGNED NOT NULL,
    categorie_id         INT UNSIGNED NOT NULL,
    date_admission       DATE NOT NULL,
    admission_inscrite_le DATE NOT NULL,
    date_sortie          DATE NULL,
    motif_sortie         ENUM('demission','exclusion','deces','demission_reputee','autre') NULL,
    sortie_inscrite_le   DATE NULL,
    created_at           DATETIME NOT NULL,
    updated_at           DATETIME NOT NULL,
    KEY idx_membres_actifs (asbl_id, date_sortie),
    KEY idx_membres_personne (personne_id),
    CONSTRAINT fk_membres_asbl FOREIGN KEY (asbl_id) REFERENCES asbl (id) ON DELETE CASCADE,
    CONSTRAINT fk_membres_personne FOREIGN KEY (personne_id) REFERENCES personnes (id) ON DELETE CASCADE,
    CONSTRAINT fk_membres_categorie FOREIGN KEY (categorie_id) REFERENCES categories_membre (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tarifs_cotisation (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    asbl_id       INT UNSIGNED NOT NULL,
    exercice_id   INT UNSIGNED NOT NULL,
    categorie_id  INT UNSIGNED NOT NULL,
    montant       DECIMAL(10,2) NOT NULL,
    created_at    DATETIME NOT NULL,
    updated_at    DATETIME NOT NULL,
    UNIQUE KEY uk_tarifs (exercice_id, categorie_id),
    CONSTRAINT fk_tarifs_asbl FOREIGN KEY (asbl_id) REFERENCES asbl (id) ON DELETE CASCADE,
    CONSTRAINT fk_tarifs_exercice FOREIGN KEY (exercice_id) REFERENCES exercices (id) ON DELETE CASCADE,
    CONSTRAINT fk_tarifs_categorie FOREIGN KEY (categorie_id) REFERENCES categories_membre (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cotisations (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    asbl_id        INT UNSIGNED NOT NULL,
    membre_id      INT UNSIGNED NOT NULL,
    exercice_id    INT UNSIGNED NOT NULL,
    montant_du     DECIMAL(10,2) NOT NULL,
    montant_paye   DECIMAL(10,2) NOT NULL DEFAULT 0,
    date_paiement  DATE NULL,
    mode_paiement  ENUM('virement','especes','bancontact','autre') NULL,
    operation_id   INT UNSIGNED NULL,
    remarque       VARCHAR(255) NULL,
    created_at     DATETIME NOT NULL,
    updated_at     DATETIME NOT NULL,
    UNIQUE KEY uk_cotisations (membre_id, exercice_id),
    KEY idx_cotisations_exercice (asbl_id, exercice_id),
    CONSTRAINT fk_cotisations_asbl FOREIGN KEY (asbl_id) REFERENCES asbl (id) ON DELETE CASCADE,
    CONSTRAINT fk_cotisations_membre FOREIGN KEY (membre_id) REFERENCES membres (id) ON DELETE CASCADE,
    CONSTRAINT fk_cotisations_exercice FOREIGN KEY (exercice_id) REFERENCES exercices (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catégories par défaut pour les ASBL déjà existantes (les nouvelles les reçoivent à la création).
INSERT INTO categories_membre (asbl_id, libelle, membre_effectif, actif, created_at, updated_at)
SELECT id, 'Membre effectif', 1, 1, created_at, created_at FROM asbl;

INSERT INTO categories_membre (asbl_id, libelle, membre_effectif, actif, created_at, updated_at)
SELECT id, 'Membre adhérent', 0, 1, created_at, created_at FROM asbl;
