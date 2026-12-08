<?php
declare(strict_types=1);

namespace Kipilo\Core;

final class Session
{
    /** Déconnexion automatique après 2 heures d'inactivité. */
    private const INACTIVITE_MAX = 7200;

    public static function demarrer(): void
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('KIPILO');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $derniere = $_SESSION['_derniere_activite'] ?? null;
        if ($derniere !== null && time() - $derniere > self::INACTIVITE_MAX) {
            $_SESSION = [];
            session_regenerate_id(true);
            flash('info', t('session.expiree'));
        }
        $_SESSION['_derniere_activite'] = time();
    }

    /** Nouvel identifiant de session (à la connexion) : empêche la fixation de session. */
    public static function regenerer(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
