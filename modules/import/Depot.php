<?php
declare(strict_types=1);

namespace Kipilo\Module\Import;

use Kipilo\Core\Database;

/** Accès SQL des imports. Toujours filtré par asbl_id. */
final class Depot
{
    public static function creer(int $asblId, string $type, string $nomFichier, string $empreinte, string $separateur, string $encodage, array $entetes, ?int $par): int
    {
        return Database::inserer(
            'INSERT INTO imports (asbl_id, type, nom_fichier, empreinte_sha256, separateur, encodage, entetes, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$asblId, $type, $nomFichier, $empreinte, $separateur, $encodage, json_encode($entetes, JSON_UNESCAPED_UNICODE), $par, maintenant()]
        );
    }

    public static function ajouterLigne(int $importId, int $numero, array $brut): void
    {
        Database::requete(
            'INSERT INTO import_lignes (import_id, numero_ligne, brut) VALUES (?, ?, ?)',
            [$importId, $numero, json_encode($brut, JSON_UNESCAPED_UNICODE)]
        );
    }

    public static function import(int $asblId, int $id): ?array
    {
        $i = Database::ligne('SELECT * FROM imports WHERE asbl_id = ? AND id = ?', [$asblId, $id]);
        if ($i !== null) {
            $i['entetes'] = json_decode($i['entetes'], true) ?: [];
            $i['correspondances'] = $i['correspondances'] ? (json_decode($i['correspondances'], true) ?: []) : null;
        }
        return $i;
    }

    public static function imports(int $asblId): array
    {
        return Database::lignes(
            'SELECT i.*, u.prenom, u.nom FROM imports i LEFT JOIN utilisateurs u ON u.id = i.created_by
              WHERE i.asbl_id = ? ORDER BY i.created_at DESC, i.id DESC LIMIT 50',
            [$asblId]
        );
    }

    public static function dejaValide(int $asblId, string $empreinte, string $type): ?array
    {
        return Database::ligne(
            "SELECT * FROM imports WHERE asbl_id = ? AND empreinte_sha256 = ? AND type = ? AND statut = 'valide' LIMIT 1",
            [$asblId, $empreinte, $type]
        );
    }

    /** Lignes d'un import (l'import doit appartenir à l'ASBL, vérifié par l'appelant). */
    public static function lignes(int $importId, ?string $statut = null, int $limite = 100000): array
    {
        $sql = 'SELECT * FROM import_lignes WHERE import_id = ?' . ($statut !== null ? ' AND statut = ?' : '') . ' ORDER BY numero_ligne LIMIT ' . $limite;
        $lignes = Database::lignes($sql, $statut !== null ? [$importId, $statut] : [$importId]);
        foreach ($lignes as &$l) {
            $l['brut'] = json_decode($l['brut'], true) ?: [];
            $l['donnees'] = $l['donnees'] ? (json_decode($l['donnees'], true) ?: []) : [];
        }
        return $lignes;
    }

    public static function majLigne(int $id, ?array $donnees, string $statut, ?string $message, ?int $cibleId = null): void
    {
        Database::requete(
            'UPDATE import_lignes SET donnees = ?, statut = ?, message = ?, cible_id = ? WHERE id = ?',
            [$donnees === null ? null : json_encode($donnees, JSON_UNESCAPED_UNICODE), $statut, $message, $cibleId, $id]
        );
    }

    public static function majImport(int $asblId, int $id, array $champs): void
    {
        $autorises = ['correspondances', 'statut', 'nb_lignes', 'nb_nouveaux', 'nb_doublons', 'nb_erreurs', 'valide_le'];
        $sets = [];
        $params = [];
        foreach ($champs as $c => $v) {
            if (!in_array($c, $autorises, true)) {
                throw new \InvalidArgumentException("Champ inconnu : $c");
            }
            $sets[] = "$c = ?";
            $params[] = is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v;
        }
        Database::requete('UPDATE imports SET ' . implode(', ', $sets) . ' WHERE asbl_id = ? AND id = ?', [...$params, $asblId, $id]);
    }

    // ---- Modèles de correspondance ------------------------------------------------------------

    /** Modèles de l'ASBL et modèles communs (asbl_id NULL, ex. xaadstudio). */
    public static function modeles(int $asblId, string $type): array
    {
        return Database::lignes(
            'SELECT * FROM modeles_import WHERE (asbl_id = ? OR asbl_id IS NULL) AND type = ? ORDER BY asbl_id IS NULL, nom',
            [$asblId, $type]
        );
    }

    public static function modele(int $asblId, int $id): ?array
    {
        $m = Database::ligne('SELECT * FROM modeles_import WHERE id = ? AND (asbl_id = ? OR asbl_id IS NULL)', [$id, $asblId]);
        if ($m !== null) {
            $m['correspondances'] = json_decode($m['correspondances'], true) ?: [];
        }
        return $m;
    }

    public static function enregistrerModele(int $asblId, string $type, string $nom, array $correspondances): void
    {
        $existant = Database::valeur('SELECT id FROM modeles_import WHERE asbl_id = ? AND type = ? AND nom = ?', [$asblId, $type, $nom]);
        $json = json_encode($correspondances, JSON_UNESCAPED_UNICODE);
        if ($existant !== null) {
            Database::requete('UPDATE modeles_import SET correspondances = ?, updated_at = ? WHERE id = ?', [$json, maintenant(), (int) $existant]);
            return;
        }
        Database::requete(
            'INSERT INTO modeles_import (asbl_id, type, nom, correspondances, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$asblId, $type, $nom, $json, maintenant(), maintenant()]
        );
    }
}
