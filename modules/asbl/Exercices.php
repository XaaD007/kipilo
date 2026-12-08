<?php
declare(strict_types=1);

namespace Kipilo\Module\Asbl;

use Kipilo\Core\Database;

/**
 * Exercices comptables d'une ASBL, générés à partir du jour/mois de début réglé sur la fiche.
 * Les exercices existants ne sont jamais modifiés : un changement de réglage ne s'applique
 * qu'aux exercices suivants (le premier d'entre eux sert de transition, plus court ou plus long).
 */
final class Exercices
{
    public static function dateValide(int $mois, int $jour): bool
    {
        // Année non bissextile : le 29 février n'est pas accepté comme début d'exercice.
        return $mois >= 1 && $mois <= 12 && $jour >= 1 && $jour <= (int) date('t', mktime(0, 0, 0, $mois, 1, 2023));
    }

    /** Début de l'exercice (selon le réglage) qui contient la date donnée. */
    public static function debutContenant(string $date, int $mois, int $jour): string
    {
        $annee = (int) substr($date, 0, 4);
        $debut = sprintf('%04d-%02d-%02d', $annee, $mois, $jour);
        return $debut <= $date ? $debut : sprintf('%04d-%02d-%02d', $annee - 1, $mois, $jour);
    }

    /** Fin d'un exercice commençant à $debut : la veille du prochain jour/mois de début. */
    public static function finPour(string $debut, int $mois, int $jour): string
    {
        $annee = (int) substr($debut, 0, 4);
        $prochain = sprintf('%04d-%02d-%02d', $annee, $mois, $jour);
        if ($prochain <= $debut) {
            $prochain = sprintf('%04d-%02d-%02d', $annee + 1, $mois, $jour);
        }
        return date('Y-m-d', strtotime($prochain . ' -1 day'));
    }

    public static function libelle(string $debut, string $fin): string
    {
        $a1 = substr($debut, 0, 4);
        $a2 = substr($fin, 0, 4);
        return $a1 === $a2 ? $a1 : $a1 . '-' . $a2;
    }

    /** Crée les exercices manquants jusqu'à celui qui contient $date (inclus). */
    public static function assurerJusqua(int $asblId, string $date): void
    {
        $asbl = Database::ligne('SELECT exercice_debut_mois, exercice_debut_jour FROM asbl WHERE id = ?', [$asblId]);
        if ($asbl === null) {
            throw new \RuntimeException('ASBL introuvable');
        }
        $mois = (int) $asbl['exercice_debut_mois'];
        $jour = (int) $asbl['exercice_debut_jour'];

        $derniereFin = Database::valeur('SELECT MAX(date_fin) FROM exercices WHERE asbl_id = ?', [$asblId]);
        $debut = $derniereFin === null
            ? self::debutContenant($date, $mois, $jour)
            : date('Y-m-d', strtotime($derniereFin . ' +1 day'));

        while ($debut <= $date) {
            $fin = self::finPour($debut, $mois, $jour);
            Database::requete(
                'INSERT INTO exercices (asbl_id, libelle, date_debut, date_fin, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
                [$asblId, self::libelle($debut, $fin), $debut, $fin, maintenant(), maintenant()]
            );
            $debut = date('Y-m-d', strtotime($fin . ' +1 day'));
        }
    }

    /**
     * Garantit qu'un exercice couvre la date, en créant au besoin les exercices suivants
     * ou précédents (import d'historique). Les exercices antérieurs suivent le réglage actuel.
     */
    public static function assurerDate(int $asblId, string $date): void
    {
        $premierDebut = Database::valeur('SELECT MIN(date_debut) FROM exercices WHERE asbl_id = ?', [$asblId]);
        if ($premierDebut !== null && $date < $premierDebut) {
            $asbl = Database::ligne('SELECT exercice_debut_mois, exercice_debut_jour FROM asbl WHERE id = ?', [$asblId]);
            while ($date < $premierDebut) {
                $fin = date('Y-m-d', strtotime($premierDebut . ' -1 day'));
                $debut = self::debutContenant($fin, (int) $asbl['exercice_debut_mois'], (int) $asbl['exercice_debut_jour']);
                Database::requete(
                    'INSERT INTO exercices (asbl_id, libelle, date_debut, date_fin, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
                    [$asblId, self::libelle($debut, $fin), $debut, $fin, maintenant(), maintenant()]
                );
                $premierDebut = $debut;
            }
            return;
        }
        self::assurerJusqua($asblId, $date);
    }

    /** À la création d'une ASBL : l'exercice en cours et le précédent (pour importer l'historique). */
    public static function initialiser(int $asblId, ?string $aujourdhui = null): void
    {
        $aujourdhui ??= date('Y-m-d');
        self::assurerJusqua($asblId, date('Y-m-d', strtotime($aujourdhui . ' -1 year')));
        self::assurerJusqua($asblId, $aujourdhui);
    }

    public static function liste(int $asblId): array
    {
        return Database::lignes('SELECT * FROM exercices WHERE asbl_id = ? ORDER BY date_debut DESC', [$asblId]);
    }

    public static function courant(int $asblId, ?string $aujourdhui = null): ?array
    {
        $aujourdhui ??= date('Y-m-d');
        self::assurerJusqua($asblId, $aujourdhui);
        return Database::ligne(
            'SELECT * FROM exercices WHERE asbl_id = ? AND date_debut <= ? AND date_fin >= ?',
            [$asblId, $aujourdhui, $aujourdhui]
        );
    }
}
