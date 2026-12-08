<?php
declare(strict_types=1);

namespace Kipilo\Core;

/** Limite les tentatives (connexion, inscription, mot de passe oublié) par e-mail et par IP. */
final class Limiteur
{
    public static function noter(string $type, string $email, string $ip, bool $reussie): void
    {
        Database::requete(
            'INSERT INTO tentatives_connexion (type, email, ip, reussie, created_at) VALUES (?, ?, ?, ?, ?)',
            [$type, $email, $ip, $reussie ? 1 : 0, maintenant()]
        );
    }

    /** Nombre de tentatives (échouées seulement, ou toutes) sur les X dernières minutes. */
    public static function compter(string $type, string $champ, string $valeur, int $minutes, bool $echecsSeulement): int
    {
        if (!in_array($champ, ['email', 'ip'], true)) {
            throw new \InvalidArgumentException('Champ invalide');
        }
        $depuis = date('Y-m-d H:i:s', time() - $minutes * 60);
        $sql = "SELECT COUNT(*) FROM tentatives_connexion WHERE type = ? AND $champ = ? AND created_at >= ?"
            . ($echecsSeulement ? ' AND reussie = 0' : '');
        return (int) Database::valeur($sql, [$type, $valeur, $depuis]);
    }
}
