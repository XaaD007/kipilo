<?php
declare(strict_types=1);

namespace Kipilo\Core;

/**
 * Applique les fichiers database/migrations/NNN_nom.sql pas encore appliqués,
 * dans l'ordre, et les note dans schema_migrations.
 */
final class Migrations
{
    public static function dossier(): string
    {
        return KIPILO_RACINE . '/database/migrations';
    }

    /** @return string[] versions déjà appliquées */
    public static function appliquees(): array
    {
        Database::requete('CREATE TABLE IF NOT EXISTS schema_migrations (
            version VARCHAR(100) NOT NULL PRIMARY KEY,
            appliquee_le DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        return Database::requete('SELECT version FROM schema_migrations ORDER BY version')
            ->fetchAll(\PDO::FETCH_COLUMN);
    }

    /** @return string[] versions en attente */
    public static function enAttente(): array
    {
        $fichiers = glob(self::dossier() . '/*.sql') ?: [];
        sort($fichiers);
        $faites = self::appliquees();
        $attente = [];
        foreach ($fichiers as $f) {
            $version = basename($f, '.sql');
            if (!in_array($version, $faites, true)) {
                $attente[] = $version;
            }
        }
        return $attente;
    }

    /** @return string[] versions appliquées lors de cet appel */
    public static function appliquer(?callable $journal = null): array
    {
        $faites = [];
        foreach (self::enAttente() as $version) {
            $sql = (string) file_get_contents(self::dossier() . "/$version.sql");
            foreach (self::instructions($sql) as $instruction) {
                Database::pdo()->exec($instruction);
            }
            Database::requete('INSERT INTO schema_migrations (version, appliquee_le) VALUES (?, ?)', [$version, maintenant()]);
            $faites[] = $version;
            if ($journal) {
                $journal($version);
            }
        }
        return $faites;
    }

    /** Découpe un fichier SQL : une instruction se termine par « ; » en fin de ligne. */
    public static function instructions(string $sql): array
    {
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? '';
        $morceaux = preg_split('/;\s*$/m', $sql) ?: [];
        return array_values(array_filter(array_map('trim', $morceaux), static fn ($s) => $s !== ''));
    }
}
