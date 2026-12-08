<?php
declare(strict_types=1);

namespace Kipilo\Module\Membres;

use Kipilo\Core\Database;

/** Accès SQL : personnes, catégories, membres, tarifs et cotisations. Toujours filtré par asbl_id. */
final class Depot
{
    public const CHAMPS_PERSONNE = [
        'type', 'nom', 'prenom', 'denomination', 'forme_legale', 'rue', 'code_postal', 'localite', 'pays',
        'email', 'telephone', 'date_naissance', 'notes',
    ];

    // ---- Catégories ---------------------------------------------------------------------

    public static function categories(int $asblId, bool $actives = false): array
    {
        return Database::lignes(
            'SELECT c.*, (SELECT COUNT(*) FROM membres m WHERE m.categorie_id = c.id) AS nb_membres
               FROM categories_membre c WHERE c.asbl_id = ?' . ($actives ? ' AND c.actif = 1' : '') . '
              ORDER BY c.membre_effectif DESC, c.libelle',
            [$asblId]
        );
    }

    public static function categorie(int $asblId, int $id): ?array
    {
        return Database::ligne('SELECT * FROM categories_membre WHERE asbl_id = ? AND id = ?', [$asblId, $id]);
    }

    public static function categorieParLibelle(int $asblId, string $libelle, int $saufId = 0): ?array
    {
        return Database::ligne('SELECT * FROM categories_membre WHERE asbl_id = ? AND libelle = ? AND id <> ?', [$asblId, $libelle, $saufId]);
    }

    public static function creerCategorie(int $asblId, string $libelle, bool $effectif): int
    {
        return Database::inserer(
            'INSERT INTO categories_membre (asbl_id, libelle, membre_effectif, actif, created_at, updated_at) VALUES (?, ?, ?, 1, ?, ?)',
            [$asblId, $libelle, $effectif ? 1 : 0, maintenant(), maintenant()]
        );
    }

    public static function modifierCategorie(int $asblId, int $id, string $libelle, bool $effectif, bool $actif): void
    {
        Database::requete(
            'UPDATE categories_membre SET libelle = ?, membre_effectif = ?, actif = ?, updated_at = ? WHERE asbl_id = ? AND id = ?',
            [$libelle, $effectif ? 1 : 0, $actif ? 1 : 0, maintenant(), $asblId, $id]
        );
    }

    // ---- Personnes ----------------------------------------------------------------------

    public static function personne(int $asblId, int $id): ?array
    {
        return Database::ligne('SELECT * FROM personnes WHERE asbl_id = ? AND id = ?', [$asblId, $id]);
    }

    public static function creerPersonne(int $asblId, array $p): int
    {
        $cols = implode(', ', self::CHAMPS_PERSONNE);
        $marques = implode(', ', array_fill(0, count(self::CHAMPS_PERSONNE), '?'));
        return Database::inserer(
            "INSERT INTO personnes (asbl_id, $cols, created_at, updated_at) VALUES (?, $marques, ?, ?)",
            [$asblId, ...array_map(static fn ($c) => $p[$c], self::CHAMPS_PERSONNE), maintenant(), maintenant()]
        );
    }

    public static function modifierPersonne(int $asblId, int $id, array $p): void
    {
        $sets = implode(', ', array_map(static fn ($c) => "$c = ?", self::CHAMPS_PERSONNE));
        Database::requete(
            "UPDATE personnes SET $sets, updated_at = ? WHERE asbl_id = ? AND id = ?",
            [...array_map(static fn ($c) => $p[$c], self::CHAMPS_PERSONNE), maintenant(), $asblId, $id]
        );
    }

    // ---- Membres ------------------------------------------------------------------------

    private const SELECT_MEMBRE = 'SELECT m.*, p.type, p.nom, p.prenom, p.denomination, p.forme_legale, p.rue, p.code_postal,
                p.localite, p.pays, p.email, p.telephone, p.date_naissance, p.notes,
                c.libelle AS categorie, c.membre_effectif
           FROM membres m
           JOIN personnes p ON p.id = m.personne_id
           JOIN categories_membre c ON c.id = m.categorie_id';

    public static function membre(int $asblId, int $id): ?array
    {
        return Database::ligne(self::SELECT_MEMBRE . ' WHERE m.asbl_id = ? AND m.id = ?', [$asblId, $id]);
    }

    /** Toutes les adhésions d'une personne (historique). */
    public static function adhesionsDe(int $asblId, int $personneId): array
    {
        return Database::lignes(self::SELECT_MEMBRE . ' WHERE m.asbl_id = ? AND m.personne_id = ? ORDER BY m.date_admission DESC', [$asblId, $personneId]);
    }

    /**
     * Liste filtrée.
     * $statut : 'actifs' (pas sortis à la date du jour), 'anciens', 'tous'.
     * Ajoute la cotisation de l'exercice donné (si $exerciceId).
     */
    public static function liste(int $asblId, string $statut, ?int $categorieId, string $recherche, ?int $exerciceId, string $aujourdhui): array
    {
        $sql = 'SELECT m.id, m.personne_id, m.date_admission, m.date_sortie, m.motif_sortie,
                       p.type, p.nom, p.prenom, p.denomination, p.email, p.telephone, p.localite,
                       c.libelle AS categorie, c.membre_effectif,
                       co.id AS cotisation_id, co.montant_du, co.montant_paye
                  FROM membres m
                  JOIN personnes p ON p.id = m.personne_id
                  JOIN categories_membre c ON c.id = m.categorie_id
                  LEFT JOIN cotisations co ON co.membre_id = m.id AND co.exercice_id = ?
                 WHERE m.asbl_id = ?';
        $params = [$exerciceId ?? 0, $asblId];
        if ($statut === 'actifs') {
            $sql .= ' AND (m.date_sortie IS NULL OR m.date_sortie > ?)';
            $params[] = $aujourdhui;
        } elseif ($statut === 'anciens') {
            $sql .= ' AND m.date_sortie IS NOT NULL AND m.date_sortie <= ?';
            $params[] = $aujourdhui;
        }
        if ($categorieId) {
            $sql .= ' AND m.categorie_id = ?';
            $params[] = $categorieId;
        }
        if ($recherche !== '') {
            $like = '%' . addcslashes($recherche, '%_\\') . '%';
            $sql .= ' AND (p.nom LIKE ? OR p.prenom LIKE ? OR p.denomination LIKE ? OR p.email LIKE ? OR p.localite LIKE ?
                           OR CONCAT(p.prenom, \' \', p.nom) LIKE ? OR CONCAT(p.nom, \' \', p.prenom) LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like, $like);
        }
        $sql .= ' ORDER BY COALESCE(p.nom, p.denomination), p.prenom, m.date_admission';
        return Database::lignes($sql, $params);
    }

    /**
     * Registre légal : membres des catégories « membre effectif ».
     * $aLaDate : membres en règle à cette date ; null = historique complet.
     */
    public static function registre(int $asblId, ?string $aLaDate): array
    {
        $sql = self::SELECT_MEMBRE . ' WHERE m.asbl_id = ? AND c.membre_effectif = 1';
        $params = [$asblId];
        if ($aLaDate !== null) {
            $sql .= ' AND m.date_admission <= ? AND (m.date_sortie IS NULL OR m.date_sortie > ?)';
            array_push($params, $aLaDate, $aLaDate);
        }
        return Database::lignes($sql . ' ORDER BY COALESCE(p.nom, p.denomination), p.prenom, m.date_admission', $params);
    }

    public static function creerMembre(int $asblId, int $personneId, int $categorieId, string $dateAdmission): int
    {
        return Database::inserer(
            'INSERT INTO membres (asbl_id, personne_id, categorie_id, date_admission, admission_inscrite_le, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$asblId, $personneId, $categorieId, $dateAdmission, date('Y-m-d'), maintenant(), maintenant()]
        );
    }

    public static function modifierAdhesion(int $asblId, int $id, int $categorieId, string $dateAdmission): void
    {
        Database::requete(
            'UPDATE membres SET categorie_id = ?, date_admission = ?, updated_at = ? WHERE asbl_id = ? AND id = ?',
            [$categorieId, $dateAdmission, maintenant(), $asblId, $id]
        );
    }

    public static function enregistrerSortie(int $asblId, int $id, ?string $date, ?string $motif): void
    {
        Database::requete(
            'UPDATE membres SET date_sortie = ?, motif_sortie = ?, sortie_inscrite_le = ?, updated_at = ? WHERE asbl_id = ? AND id = ?',
            [$date, $motif, $date === null ? null : date('Y-m-d'), maintenant(), $asblId, $id]
        );
    }

    // ---- Tarifs et cotisations ------------------------------------------------------------

    public static function exercice(int $asblId, int $id): ?array
    {
        return Database::ligne('SELECT * FROM exercices WHERE asbl_id = ? AND id = ?', [$asblId, $id]);
    }

    /** @return array<int,string> categorie_id => montant */
    public static function tarifs(int $asblId, int $exerciceId): array
    {
        $t = [];
        foreach (Database::lignes('SELECT categorie_id, montant FROM tarifs_cotisation WHERE asbl_id = ? AND exercice_id = ?', [$asblId, $exerciceId]) as $l) {
            $t[(int) $l['categorie_id']] = $l['montant'];
        }
        return $t;
    }

    public static function definirTarif(int $asblId, int $exerciceId, int $categorieId, ?string $montant): void
    {
        if ($montant === null) {
            Database::requete('DELETE FROM tarifs_cotisation WHERE asbl_id = ? AND exercice_id = ? AND categorie_id = ?', [$asblId, $exerciceId, $categorieId]);
            return;
        }
        Database::requete(
            'INSERT INTO tarifs_cotisation (asbl_id, exercice_id, categorie_id, montant, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE montant = VALUES(montant), updated_at = VALUES(updated_at)',
            [$asblId, $exerciceId, $categorieId, $montant, maintenant(), maintenant()]
        );
    }

    /** Membres présents à un moment de l'exercice et sans cotisation pour cet exercice. */
    public static function membresSansCotisation(int $asblId, array $exercice): array
    {
        return Database::lignes(
            'SELECT m.id, m.categorie_id FROM membres m
              WHERE m.asbl_id = ? AND m.date_admission <= ? AND (m.date_sortie IS NULL OR m.date_sortie >= ?)
                AND NOT EXISTS (SELECT 1 FROM cotisations co WHERE co.membre_id = m.id AND co.exercice_id = ?)',
            [$asblId, $exercice['date_fin'], $exercice['date_debut'], (int) $exercice['id']]
        );
    }

    public static function creerCotisation(int $asblId, int $membreId, int $exerciceId, string $montantDu): int
    {
        return Database::inserer(
            'INSERT INTO cotisations (asbl_id, membre_id, exercice_id, montant_du, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$asblId, $membreId, $exerciceId, $montantDu, maintenant(), maintenant()]
        );
    }

    public static function cotisation(int $asblId, int $id): ?array
    {
        return Database::ligne(
            'SELECT co.*, e.libelle AS exercice, p.type, p.nom, p.prenom, p.denomination
               FROM cotisations co
               JOIN exercices e ON e.id = co.exercice_id
               JOIN membres m ON m.id = co.membre_id
               JOIN personnes p ON p.id = m.personne_id
              WHERE co.asbl_id = ? AND co.id = ?',
            [$asblId, $id]
        );
    }

    public static function cotisationsExercice(int $asblId, int $exerciceId): array
    {
        return Database::lignes(
            'SELECT co.*, m.id AS membre_id, p.type, p.nom, p.prenom, p.denomination, p.email, c.libelle AS categorie
               FROM cotisations co
               JOIN membres m ON m.id = co.membre_id
               JOIN personnes p ON p.id = m.personne_id
               JOIN categories_membre c ON c.id = m.categorie_id
              WHERE co.asbl_id = ? AND co.exercice_id = ?
              ORDER BY COALESCE(p.nom, p.denomination), p.prenom',
            [$asblId, $exerciceId]
        );
    }

    public static function cotisationsMembre(int $asblId, int $membreId): array
    {
        return Database::lignes(
            'SELECT co.*, e.libelle AS exercice FROM cotisations co JOIN exercices e ON e.id = co.exercice_id
              WHERE co.asbl_id = ? AND co.membre_id = ? ORDER BY e.date_debut DESC',
            [$asblId, $membreId]
        );
    }

    public static function enregistrerPaiement(int $asblId, int $id, string $du, string $paye, ?string $date, ?string $mode, ?string $remarque): void
    {
        Database::requete(
            'UPDATE cotisations SET montant_du = ?, montant_paye = ?, date_paiement = ?, mode_paiement = ?, remarque = ?, updated_at = ?
              WHERE asbl_id = ? AND id = ?',
            [$du, $paye, $date, $mode, $remarque, maintenant(), $asblId, $id]
        );
    }
}
