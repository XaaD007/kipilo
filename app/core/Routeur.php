<?php
declare(strict_types=1);

namespace Kipilo\Core;

/**
 * Trouve l'action demandée (index.php?m=module&a=action).
 * Chaque module déclare ses routes dans modules/<module>/routes.php :
 *   'action' => ['acces' => 'invite|public|connecte|superadmin', 'GET' => 'methode', 'POST' => 'methode']
 *   - invite     : réservé aux visiteurs non connectés (connexion, inscription…)
 *   - public     : tout le monde
 *   - connecte   : utilisateur connecté (les droits par ASBL sont vérifiés dans le contrôleur)
 *   - superadmin : super-admin de la plateforme
 */
final class Routeur
{
    private const ACCES = ['invite', 'public', 'connecte', 'superadmin'];

    /** @return array{module: string, classe: string, methode: string, acces: string} */
    public static function resoudre(string $module, string $action, string $methodeHttp): array
    {
        if (!preg_match('/^[a-z]{2,30}$/', $module) || !preg_match('/^[a-z_]{2,40}$/', $action)) {
            throw new PageIntrouvable();
        }
        $fichier = KIPILO_RACINE . "/modules/$module/routes.php";
        if (!is_file($fichier)) {
            throw new PageIntrouvable();
        }
        $routes = require $fichier;
        $route = $routes[$action] ?? null;
        if (!is_array($route) || !isset($route[$methodeHttp]) || !in_array($route['acces'] ?? '', self::ACCES, true)) {
            throw new PageIntrouvable();
        }
        return [
            'module'  => $module,
            'classe'  => 'Kipilo\\Module\\' . ucfirst($module) . '\\Controleur',
            'methode' => $route[$methodeHttp],
            'acces'   => $route['acces'],
        ];
    }
}
