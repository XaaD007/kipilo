-- Étape 4 : comptabilité simplifiée (comptes financiers, catégories, journal des recettes et dépenses)

CREATE TABLE comptes_financiers (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    asbl_id     INT UNSIGNED NOT NULL,
    type        ENUM('banque','caisse','epargne') NOT NULL,
    libelle     VARCHAR(100) NOT NULL,
    iban        VARCHAR(34) NULL,
    actif       TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL,
    updated_at  DATETIME NOT NULL,
    UNIQUE KEY uk_comptes_libelle (asbl_id, libelle),
    CONSTRAINT fk_comptes_asbl FOREIGN KEY (asbl_id) REFERENCES asbl (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE soldes_ouverture (
    compte_id    INT UNSIGNED NOT NULL,
    exercice_id  INT UNSIGNED NOT NULL,
    montant      DECIMAL(12,2) NOT NULL,
    created_at   DATETIME NOT NULL,
    updated_at   DATETIME NOT NULL,
    PRIMARY KEY (compte_id, exercice_id),
    CONSTRAINT fk_soldes_compte FOREIGN KEY (compte_id) REFERENCES comptes_financiers (id) ON DELETE CASCADE,
    CONSTRAINT fk_soldes_exercice FOREIGN KEY (exercice_id) REFERENCES exercices (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories_compta (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    asbl_id     INT UNSIGNED NOT NULL,
    sens        ENUM('recette','depense') NOT NULL,
    libelle     VARCHAR(100) NOT NULL,
    code_mar    VARCHAR(10) NULL,
    actif       TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL,
    updated_at  DATETIME NOT NULL,
    UNIQUE KEY uk_categories_compta (asbl_id, sens, libelle),
    CONSTRAINT fk_categories_compta_asbl FOREIGN KEY (asbl_id) REFERENCES asbl (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE operations (
    id                     INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    asbl_id                INT UNSIGNED NOT NULL,
    exercice_id            INT UNSIGNED NOT NULL,
    numero_piece           INT UNSIGNED NOT NULL,
    date_operation         DATE NOT NULL,
    sens                   ENUM('recette','depense','transfert') NOT NULL,
    compte_id              INT UNSIGNED NOT NULL,
    compte_destination_id  INT UNSIGNED NULL,
    montant                DECIMAL(12,2) NOT NULL,
    categorie_id           INT UNSIGNED NULL,
    libelle                VARCHAR(255) NOT NULL,
    tiers                  VARCHAR(200) NULL,
    reference_banque       VARCHAR(100) NULL,
    empreinte_doublon      CHAR(64) NOT NULL,
    import_id              INT UNSIGNED NULL,
    created_by             INT UNSIGNED NULL,
    created_at             DATETIME NOT NULL,
    updated_at             DATETIME NOT NULL,
    UNIQUE KEY uk_operations_piece (exercice_id, numero_piece),
    KEY idx_operations_date (asbl_id, date_operation),
    KEY idx_operations_empreinte (asbl_id, empreinte_doublon),
    KEY idx_operations_reference (asbl_id, reference_banque),
    CONSTRAINT fk_operations_asbl FOREIGN KEY (asbl_id) REFERENCES asbl (id) ON DELETE CASCADE,
    CONSTRAINT fk_operations_exercice FOREIGN KEY (exercice_id) REFERENCES exercices (id),
    CONSTRAINT fk_operations_compte FOREIGN KEY (compte_id) REFERENCES comptes_financiers (id),
    CONSTRAINT fk_operations_destination FOREIGN KEY (compte_destination_id) REFERENCES comptes_financiers (id),
    CONSTRAINT fk_operations_categorie FOREIGN KEY (categorie_id) REFERENCES categories_compta (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
