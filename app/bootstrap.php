<?php
declare(strict_types=1);

// Point de départ commun : site (public/index.php), scripts CLI et tests.

define('KIPILO_RACINE', dirname(__DIR__));

date_default_timezone_set('Europe/Brussels');
mb_internal_encoding('UTF-8');

// Chargement automatique des classes :
//   Kipilo\Core\Database                 -> app/core/Database.php
//   Kipilo\Module\Utilisateurs\Comptes   -> modules/utilisateurs/Comptes.php
spl_autoload_register(static function (string $classe): void {
    $parties = explode('\\', $classe);
    if ($parties[0] !== 'Kipilo' || count($parties) < 3) {
        return;
    }
    if ($parties[1] === 'Core' && count($parties) === 3) {
        $fichier = KIPILO_RACINE . '/app/core/' . $parties[2] . '.php';
    } elseif ($parties[1] === 'Module' && count($parties) === 4) {
        $fichier = KIPILO_RACINE . '/modules/' . strtolower($parties[2]) . '/' . $parties[3] . '.php';
    } else {
        return;
    }
    if (is_file($fichier)) {
        require $fichier;
    }
});

require KIPILO_RACINE . '/app/core/helpers.php';

$fichierConfig = KIPILO_RACINE . '/config/config.php';
if (!is_file($fichierConfig)) {
    http_response_code(500);
    exit("Configuration manquante : copiez config/config.exemple.php en config/config.php.\n");
}
\Kipilo\Core\Config::charger(require $fichierConfig);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', KIPILO_RACINE . '/storage/logs/php-erreurs.log');
