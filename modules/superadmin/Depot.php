<?php
declare(strict_types=1);

namespace Kipilo\Module\Superadmin;

use Kipilo\Core\Database;

/**
 * Vue d'ensemble de la plateforme. Volontairement limitée aux comptes et aux ASBL :
 * le super-admin ne voit pas les données métier (membres, compta…) des ASBL.
 */
final class Depot
{
    public static function utilisateurs(): array
    {
        return Database::lignes(
            'SELECT u.id, u.email, u.prenom, u.nom, u.actif, u.super_admin, u.email_confirme_le,
                    u.derniere_connexion, u.created_at, COUNT(ua.asbl_id) AS nb_asbl
               FROM utilisateurs u
               LEFT JOIN utilisateur_asbl ua ON ua.utilisateur_id = u.id
              GROUP BY u.id
              ORDER BY u.created_at DESC'
        );
    }

    public static function asbls(): array
    {
        return Database::lignes(
            'SELECT a.id, a.denomination, a.numero_entreprise, a.suspendue, a.created_at,
                    COUNT(ua.utilisateur_id) AS nb_utilisateurs
               FROM asbl a
               LEFT JOIN utilisateur_asbl ua ON ua.asbl_id = a.id
              GROUP BY a.id
              ORDER BY a.denomination'
        );
    }

    /** @return bool nouvel état actif, ou null si l'utilisateur n'existe pas */
    public static function basculerUtilisateur(int $id): ?bool
    {
        $actif = Database::valeur('SELECT actif FROM utilisateurs WHERE id = ?', [$id]);
        if ($actif === null) {
            return null;
        }
        $nouveau = (int) $actif === 1 ? 0 : 1;
        Database::requete('UPDATE utilisateurs SET actif = ?, updated_at = ? WHERE id = ?', [$nouveau, maintenant(), $id]);
        return $nouveau === 1;
    }

    /** @return bool nouvel état suspendu, ou null si l'ASBL n'existe pas */
    public static function basculerAsbl(int $id): ?bool
    {
        $suspendue = Database::valeur('SELECT suspendue FROM asbl WHERE id = ?', [$id]);
        if ($suspendue === null) {
            return null;
        }
        $nouveau = (int) $suspendue === 1 ? 0 : 1;
        Database::requete('UPDATE asbl SET suspendue = ?, updated_at = ? WHERE id = ?', [$nouveau, maintenant(), $id]);
        return $nouveau === 1;
    }
}
