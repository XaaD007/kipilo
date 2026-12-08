<?php
declare(strict_types=1);

// Point d'entrée unique du site : index.php?m=<module>&a=<action>

use Kipilo\Core\AccesRefuse;
use Kipilo\Core\Auth;
use Kipilo\Core\Config;
use Kipilo\Core\Csrf;
use Kipilo\Core\PageIntrouvable;
use Kipilo\Core\Routeur;
use Kipilo\Core\Session;
use Kipilo\Core\Vue;

require dirname(__DIR__) . '/app/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; "
    . "form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
header('Cache-Control: no-store');

Session::demarrer();

try {
    $methodeHttp = $_SERVER['REQUEST_METHOD'] === 'POST' ? 'POST' : 'GET';
    $module = (string) ($_GET['m'] ?? (Auth::estConnecte() ? 'accueil' : 'utilisateurs'));
    $action = (string) ($_GET['a'] ?? 'index');
    $route = Routeur::resoudre($module, $action, $methodeHttp);

    switch ($route['acces']) {
        case 'invite':
            if (Auth::estConnecte()) {
                redirection(url('accueil'));
            }
            break;
        case 'connecte':
            if (!Auth::estConnecte()) {
                flash('info', t('connexion.requise'));
                redirection(url('utilisateurs', 'connexion'));
            }
            break;
        case 'superadmin':
            if (!Auth::estSuperAdmin()) {
                throw new AccesRefuse(t('erreur.acces_refuse'));
            }
            break;
    }

    if ($methodeHttp === 'POST' && !Csrf::valide($_POST['_csrf'] ?? null)) {
        Vue::erreur(400, t('erreur.csrf'));
        exit;
    }

    $controleur = new $route['classe']();
    $controleur->{$route['methode']}();
} catch (PageIntrouvable) {
    Vue::erreur(404, t('erreur.introuvable'));
} catch (AccesRefuse $e) {
    Vue::erreur(403, $e->getMessage() ?: t('erreur.acces_refuse'));
} catch (\Throwable $e) {
    error_log((string) $e);
    $message = Config::estLocal() ? $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')' : t('erreur.interne');
    try {
        Vue::erreur(500, $message);
    } catch (\Throwable) {
        http_response_code(500);
        echo e(t('erreur.interne'));
    }
}
