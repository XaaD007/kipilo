<?php
declare(strict_types=1);

namespace Kipilo\Core;

/**
 * Rôles par ASBL et ASBL active.
 * L'ASBL active vient TOUJOURS de la session, revérifiée en base à chaque requête.
 */
final class Droits
{
    public const ROLES = ['admin', 'tresorier', 'secretaire', 'lecteur'];

    /** Permission => rôles autorisés. */
    private const PERMISSIONS = [
        'asbl.voir'           => ['admin', 'tresorier', 'secretaire', 'lecteur'],
        'asbl.modifier'       => ['admin'],
        'utilisateurs.gerer'  => ['admin'],
        'audit.voir'          => ['admin'],
        'membres.voir'        => ['admin', 'tresorier', 'secretaire', 'lecteur'],
        'membres.modifier'    => ['admin', 'secretaire'],
        'cotisations.voir'    => ['admin', 'tresorier', 'secretaire', 'lecteur'],
        'cotisations.modifier'=> ['admin', 'tresorier'],
        'compta.voir'         => ['admin', 'tresorier', 'secretaire', 'lecteur'],
        'compta.modifier'     => ['admin', 'tresorier'],
        'import.membres'      => ['admin', 'secretaire'],
        'import.operations'   => ['admin', 'tresorier'],
    ];

    private static ?array $asbl = null;
    private static bool $charge = false;

    public static function roleAutorise(string $role, string $permission): bool
    {
        if (!isset(self::PERMISSIONS[$permission])) {
            throw new \InvalidArgumentException("Permission inconnue : $permission");
        }
        return in_array($role, self::PERMISSIONS[$permission], true);
    }

    /** ASBL (non suspendues) de l'utilisateur, avec son rôle. */
    public static function asblsDe(int $utilisateurId): array
    {
        return Database::lignes(
            'SELECT a.id, a.denomination, ua.role
               FROM utilisateur_asbl ua
               JOIN asbl a ON a.id = ua.asbl_id
              WHERE ua.utilisateur_id = ? AND a.suspendue = 0
              ORDER BY a.denomination',
            [$utilisateurId]
        );
    }

    /** Rend une ASBL active, seulement si l'utilisateur connecté en est membre. */
    public static function choisirAsbl(int $asblId): bool
    {
        $uid = Auth::id();
        if ($uid === null) {
            return false;
        }
        foreach (self::asblsDe($uid) as $a) {
            if ((int) $a['id'] === $asblId) {
                $_SESSION['asbl_id'] = $asblId;
                self::$charge = false;
                return true;
            }
        }
        return false;
    }

    /** ASBL active avec le rôle de l'utilisateur, ou null. */
    public static function asblActive(): ?array
    {
        if (!self::$charge) {
            self::$charge = true;
            self::$asbl = null;
            $uid = Auth::id();
            $asblId = $_SESSION['asbl_id'] ?? null;
            if ($uid !== null && $asblId !== null) {
                self::$asbl = Database::ligne(
                    'SELECT a.*, ua.role
                       FROM asbl a
                       JOIN utilisateur_asbl ua ON ua.asbl_id = a.id AND ua.utilisateur_id = ?
                      WHERE a.id = ? AND a.suspendue = 0',
                    [$uid, (int) $asblId]
                );
                if (self::$asbl === null) {
                    unset($_SESSION['asbl_id']);
                }
            }
        }
        return self::$asbl;
    }

    /** Identifiant de l'ASBL active ; lève AccesRefuse s'il n'y en a pas. */
    public static function asblId(): int
    {
        $a = self::asblActive();
        if ($a === null) {
            throw new AccesRefuse(t('erreur.pas_d_asbl'));
        }
        return (int) $a['id'];
    }

    public static function peut(string $permission): bool
    {
        $a = self::asblActive();
        return $a !== null && self::roleAutorise((string) $a['role'], $permission);
    }

    public static function exiger(string $permission): void
    {
        if (!self::peut($permission)) {
            throw new AccesRefuse(t('erreur.acces_refuse'));
        }
    }

    public static function oublierCache(): void
    {
        self::$charge = false;
    }
}
