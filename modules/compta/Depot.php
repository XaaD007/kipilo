<?php
declare(strict_types=1);

namespace Kipilo\Module\Compta;

use Kipilo\Core\Database;

/** Accès SQL de la comptabilité simplifiée. Toujours filtré par asbl_id. */
final class Depot
{
    // ---- Comptes financiers -------------------------------------------------------------

    public static function comptes(int $asblId, bool $actifs = false): array
    {
        return Database::lignes(
            'SELECT * FROM comptes_financiers WHERE asbl_id = ?' . ($actifs ? ' AND actif = 1' : '') . ' ORDER BY FIELD(type, \'banque\', \'epargne\', \'caisse\'), libelle',
            [$asblId]
        );
    }

    public static function compte(int $asblId, int $id): ?array
    {
        return Database::ligne('SELECT * FROM comptes_financiers WHERE asbl_id = ? AND id = ?', [$asblId, $id]);
    }

    public static function compteParLibelle(int $asblId, string $libelle, int $saufId = 0): ?array
    {
        return Database::ligne('SELECT * FROM comptes_financiers WHERE asbl_id = ? AND libelle = ? AND id <> ?', [$asblId, $libelle, $saufId]);
    }

    public static function creerCompte(int $asblId, string $type, string $libelle, ?string $iban): int
    {
        return Database::inserer(
            'INSERT INTO comptes_financiers (asbl_id, type, libelle, iban, actif, created_at, updated_at) VALUES (?, ?, ?, ?, 1, ?, ?)',
            [$asblId, $type, $libelle, $iban, maintenant(), maintenant()]
        );
    }

    public static function modifierCompte(int $asblId, int $id, string $type, string $libelle, ?string $iban, bool $actif): void
    {
        Database::requete(
            'UPDATE comptes_financiers SET type = ?, libelle = ?, iban = ?, actif = ?, updated_at = ? WHERE asbl_id = ? AND id = ?',
            [$type, $libelle, $iban, $actif ? 1 : 0, maintenant(), $asblId, $id]
        );
    }

    /** @return array<int,string> compte_id => montant */
    public static function soldesOuverture(int $asblId, int $exerciceId): array
    {
        $s = [];
        foreach (Database::lignes(
            'SELECT so.compte_id, so.montant FROM soldes_ouverture so JOIN comptes_financiers c ON c.id = so.compte_id
              WHERE c.asbl_id = ? AND so.exercice_id = ?',
            [$asblId, $exerciceId]
        ) as $l) {
            $s[(int) $l['compte_id']] = $l['montant'];
        }
        return $s;
    }

    public static function definirSoldeOuverture(int $compteId, int $exerciceId, string $montant): void
    {
        Database::requete(
            'INSERT INTO soldes_ouverture (compte_id, exercice_id, montant, created_at, updated_at) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE montant = VALUES(montant), updated_at = VALUES(updated_at)',
            [$compteId, $exerciceId, $montant, maintenant(), maintenant()]
        );
    }

    // ---- Catégories -----------------------------------------------------------------------

    public static function categories(int $asblId, ?string $sens = null, bool $actives = false): array
    {
        $sql = 'SELECT c.*, (SELECT COUNT(*) FROM operations o WHERE o.categorie_id = c.id) AS nb_operations
                  FROM categories_compta c WHERE c.asbl_id = ?';
        $params = [$asblId];
        if ($sens !== null) {
            $sql .= ' AND c.sens = ?';
            $params[] = $sens;
        }
        if ($actives) {
            $sql .= ' AND c.actif = 1';
        }
        return Database::lignes($sql . ' ORDER BY c.sens DESC, c.code_mar IS NULL, c.code_mar, c.libelle', $params);
    }

    public static function categorie(int $asblId, int $id): ?array
    {
        return Database::ligne('SELECT * FROM categories_compta WHERE asbl_id = ? AND id = ?', [$asblId, $id]);
    }

    public static function categorieParLibelle(int $asblId, string $sens, string $libelle, int $saufId = 0): ?array
    {
        return Database::ligne(
            'SELECT * FROM categories_compta WHERE asbl_id = ? AND sens = ? AND libelle = ? AND id <> ?',
            [$asblId, $sens, $libelle, $saufId]
        );
    }

    public static function categorieParCode(int $asblId, string $sens, string $code): ?array
    {
        return Database::ligne(
            'SELECT * FROM categories_compta WHERE asbl_id = ? AND sens = ? AND code_mar = ? AND actif = 1 ORDER BY id LIMIT 1',
            [$asblId, $sens, $code]
        );
    }

    public static function creerCategorie(int $asblId, string $sens, string $libelle, ?string $code): int
    {
        return Database::inserer(
            'INSERT INTO categories_compta (asbl_id, sens, libelle, code_mar, actif, created_at, updated_at) VALUES (?, ?, ?, ?, 1, ?, ?)',
            [$asblId, $sens, $libelle, $code, maintenant(), maintenant()]
        );
    }

    public static function modifierCategorie(int $asblId, int $id, string $libelle, ?string $code, bool $actif): void
    {
        Database::requete(
            'UPDATE categories_compta SET libelle = ?, code_mar = ?, actif = ?, updated_at = ? WHERE asbl_id = ? AND id = ?',
            [$libelle, $code, $actif ? 1 : 0, maintenant(), $asblId, $id]
        );
    }

    // ---- Opérations -------------------------------------------------------------------------

    private const SELECT_OPERATION = 'SELECT o.*, c.libelle AS compte, cd.libelle AS compte_destination,
                cat.libelle AS categorie, cat.code_mar, e.libelle AS exercice, e.cloture
           FROM operations o
           JOIN comptes_financiers c ON c.id = o.compte_id
           LEFT JOIN comptes_financiers cd ON cd.id = o.compte_destination_id
           LEFT JOIN categories_compta cat ON cat.id = o.categorie_id
           JOIN exercices e ON e.id = o.exercice_id';

    public static function operation(int $asblId, int $id): ?array
    {
        return Database::ligne(self::SELECT_OPERATION . ' WHERE o.asbl_id = ? AND o.id = ?', [$asblId, $id]);
    }

    /** Filtres : compte, categorie, sens, q (texte). */
    public static function journal(int $asblId, int $exerciceId, array $f = []): array
    {
        $sql = self::SELECT_OPERATION . ' WHERE o.asbl_id = ? AND o.exercice_id = ?';
        $params = [$asblId, $exerciceId];
        if (!empty($f['compte'])) {
            $sql .= ' AND (o.compte_id = ? OR o.compte_destination_id = ?)';
            array_push($params, (int) $f['compte'], (int) $f['compte']);
        }
        if (!empty($f['categorie'])) {
            $sql .= ' AND o.categorie_id = ?';
            $params[] = (int) $f['categorie'];
        }
        if (!empty($f['sens'])) {
            $sql .= ' AND o.sens = ?';
            $params[] = (string) $f['sens'];
        }
        if (!empty($f['q'])) {
            $like = '%' . addcslashes((string) $f['q'], '%_\\') . '%';
            $sql .= ' AND (o.libelle LIKE ? OR o.tiers LIKE ? OR o.reference_banque LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        return Database::lignes($sql . ' ORDER BY o.date_operation, o.numero_piece', $params);
    }

    public static function prochainNumero(int $exerciceId): int
    {
        return (int) Database::valeur('SELECT COALESCE(MAX(numero_piece), 0) + 1 FROM operations WHERE exercice_id = ?', [$exerciceId]);
    }

    public static function creerOperation(array $o): int
    {
        return Database::inserer(
            'INSERT INTO operations (asbl_id, exercice_id, numero_piece, date_operation, sens, compte_id, compte_destination_id,
                    montant, categorie_id, libelle, tiers, reference_banque, empreinte_doublon, import_id, created_by, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $o['asbl_id'], $o['exercice_id'], $o['numero_piece'], $o['date_operation'], $o['sens'], $o['compte_id'],
                $o['compte_destination_id'], $o['montant'], $o['categorie_id'], $o['libelle'], $o['tiers'],
                $o['reference_banque'], $o['empreinte_doublon'], $o['import_id'] ?? null, $o['created_by'], maintenant(), maintenant(),
            ]
        );
    }

    public static function modifierOperation(int $asblId, int $id, array $o): void
    {
        Database::requete(
            'UPDATE operations SET exercice_id = ?, numero_piece = ?, date_operation = ?, sens = ?, compte_id = ?, compte_destination_id = ?,
                    montant = ?, categorie_id = ?, libelle = ?, tiers = ?, reference_banque = ?, empreinte_doublon = ?, updated_at = ?
              WHERE asbl_id = ? AND id = ?',
            [
                $o['exercice_id'], $o['numero_piece'], $o['date_operation'], $o['sens'], $o['compte_id'], $o['compte_destination_id'],
                $o['montant'], $o['categorie_id'], $o['libelle'], $o['tiers'], $o['reference_banque'], $o['empreinte_doublon'],
                maintenant(), $asblId, $id,
            ]
        );
    }

    public static function supprimerOperation(int $asblId, int $id): void
    {
        Database::requete('UPDATE cotisations SET operation_id = NULL WHERE asbl_id = ? AND operation_id = ?', [$asblId, $id]);
        Database::requete('DELETE FROM operations WHERE asbl_id = ? AND id = ?', [$asblId, $id]);
    }

    /** Doublon probable : même référence bancaire, ou même empreinte. */
    public static function doublon(int $asblId, string $empreinte, ?string $reference, int $saufId = 0): ?array
    {
        return Database::ligne(
            'SELECT id, numero_piece, exercice_id FROM operations
              WHERE asbl_id = ? AND id <> ? AND (empreinte_doublon = ?' . ($reference !== null ? ' OR reference_banque = ?' : '') . ')
              LIMIT 1',
            $reference !== null ? [$asblId, $saufId, $empreinte, $reference] : [$asblId, $saufId, $empreinte]
        );
    }

    /** Totaux par catégorie pour un exercice (hors transferts). */
    public static function totauxParCategorie(int $asblId, int $exerciceId): array
    {
        return Database::lignes(
            'SELECT o.sens, cat.id, cat.libelle, cat.code_mar, SUM(o.montant) AS total, COUNT(*) AS nb
               FROM operations o JOIN categories_compta cat ON cat.id = o.categorie_id
              WHERE o.asbl_id = ? AND o.exercice_id = ? AND o.sens IN (\'recette\', \'depense\')
              GROUP BY o.sens, cat.id, cat.libelle, cat.code_mar
              ORDER BY o.sens DESC, cat.code_mar IS NULL, cat.code_mar, cat.libelle',
            [$asblId, $exerciceId]
        );
    }

    /** Mouvements par compte (entrées, sorties) pour un exercice, jusqu'à une date incluse (facultatif). */
    public static function mouvementsParCompte(int $asblId, int $exerciceId, ?string $jusqua = null): array
    {
        $filtreDate = $jusqua !== null ? ' AND o.date_operation <= ?' : '';
        $p = $jusqua !== null ? [$asblId, $exerciceId, $jusqua] : [$asblId, $exerciceId];
        $m = [];
        $ajouter = static function (int $compte, string $champ, string $total) use (&$m): void {
            $m[$compte] ??= ['entrees' => '0.00', 'sorties' => '0.00'];
            $m[$compte][$champ] = $total;
        };
        foreach (Database::lignes(
            "SELECT o.compte_id, SUM(CASE WHEN o.sens = 'recette' THEN o.montant ELSE 0 END) AS entrees,
                    SUM(CASE WHEN o.sens IN ('depense', 'transfert') THEN o.montant ELSE 0 END) AS sorties
               FROM operations o WHERE o.asbl_id = ? AND o.exercice_id = ?$filtreDate GROUP BY o.compte_id",
            $p
        ) as $l) {
            $ajouter((int) $l['compte_id'], 'entrees', $l['entrees']);
            $ajouter((int) $l['compte_id'], 'sorties', $l['sorties']);
        }
        foreach (Database::lignes(
            "SELECT o.compte_destination_id AS compte_id, SUM(o.montant) AS total
               FROM operations o WHERE o.asbl_id = ? AND o.exercice_id = ? AND o.sens = 'transfert'$filtreDate GROUP BY o.compte_destination_id",
            $p
        ) as $l) {
            $actuel = $m[(int) $l['compte_id']]['entrees'] ?? '0.00';
            $ajouter((int) $l['compte_id'], 'entrees', \Kipilo\Core\Montant::depuisCentimes(
                \Kipilo\Core\Montant::centimes($actuel) + \Kipilo\Core\Montant::centimes($l['total'])
            ));
        }
        return $m;
    }

    public static function cloturerExercice(int $asblId, int $exerciceId, bool $cloture): void
    {
        Database::requete('UPDATE exercices SET cloture = ?, updated_at = ? WHERE asbl_id = ? AND id = ?', [$cloture ? 1 : 0, maintenant(), $asblId, $exerciceId]);
    }

    public static function lierCotisation(int $asblId, int $cotisationId, int $operationId): void
    {
        Database::requete('UPDATE cotisations SET operation_id = ? WHERE asbl_id = ? AND id = ?', [$operationId, $asblId, $cotisationId]);
    }
}
