<?php
declare(strict_types=1);

namespace Kipilo\Core;

/**
 * Offre Kipilo : socle gratuit (fiche ASBL, équipe, Membres) + modules payants par ASBL et par an.
 * À la création d'une ASBL : essai gratuit de tous les modules payants pendant ESSAI_JOURS.
 */
final class Modules
{
    public const ESSAI_JOURS = 30;

    /** Modules payants (ordre d'affichage). Les modules absents de cette liste sont gratuits. */
    public const PAYANTS = ['compta', 'factures', 'dons', 'ag', 'mandats', 'subsides'];

    public static function estPayant(string $module): bool
    {
        return in_array($module, self::PAYANTS, true);
    }

    public static function actif(int $asblId, string $module, ?string $aujourdhui = null): bool
    {
        if (!self::estPayant($module)) {
            return true;
        }
        $aujourdhui ??= date('Y-m-d');
        return Database::valeur(
            'SELECT 1 FROM asbl_modules
              WHERE asbl_id = ? AND module = ? AND date_debut <= ? AND (date_fin IS NULL OR date_fin >= ?)',
            [$asblId, $module, $aujourdhui, $aujourdhui]
        ) !== null;
    }

    /** Lève AccesRefuse si le module n'est pas actif pour l'ASBL active. */
    public static function exiger(string $module): void
    {
        if (!self::actif(Droits::asblId(), $module)) {
            throw new AccesRefuse(t('module.inactif', ['module' => t('module.' . $module)]));
        }
    }

    public static function demarrerEssai(int $asblId, ?string $aujourdhui = null): void
    {
        $aujourdhui ??= date('Y-m-d');
        $fin = date('Y-m-d', strtotime($aujourdhui . ' +' . (self::ESSAI_JOURS - 1) . ' days'));
        foreach (self::PAYANTS as $module) {
            Database::requete(
                'INSERT IGNORE INTO asbl_modules (asbl_id, module, statut, date_debut, date_fin, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$asblId, $module, 'essai', $aujourdhui, $fin, maintenant(), maintenant()]
            );
        }
    }

    /** État de chaque module payant pour l'affichage : statut, date de fin, actif. */
    public static function etat(int $asblId, ?string $aujourdhui = null): array
    {
        $aujourdhui ??= date('Y-m-d');
        $lignes = [];
        foreach (Database::lignes('SELECT * FROM asbl_modules WHERE asbl_id = ?', [$asblId]) as $l) {
            $lignes[$l['module']] = $l;
        }
        $etat = [];
        foreach (self::PAYANTS as $module) {
            $l = $lignes[$module] ?? null;
            $etat[$module] = [
                'statut'   => $l['statut'] ?? null,
                'date_fin' => $l['date_fin'] ?? null,
                'actif'    => $l !== null && $l['date_debut'] <= $aujourdhui
                              && ($l['date_fin'] === null || $l['date_fin'] >= $aujourdhui),
            ];
        }
        return $etat;
    }
}
