<?php
declare(strict_types=1);

// Lance tous les tests automatiques, UNIQUEMENT sur kipilo_test (recréée à chaque lancement).
//   C:\xampp\php\php.exe tests\lanceur.php            -> tous les tests
//   C:\xampp\php\php.exe tests\lanceur.php connexion  -> seulement les tests dont le nom contient « connexion »

use Kipilo\Core\Auth;
use Kipilo\Core\Config;
use Kipilo\Core\Database;
use Kipilo\Core\Droits;
use Kipilo\Core\Mailer;

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
require KIPILO_RACINE . '/database/donnees_test.php';
require __DIR__ . '/outils.php';

// Garde-fous : base de test, aucun e-mail réel, mails écrits dans un dossier temporaire.
Config::definir('base', 'test');
Config::definir('mail.mode', 'fichier');
Config::definir('mail.dossier', sys_get_temp_dir() . '/kipilo-tests-mails');
Config::definir('url_base', 'http://localhost');
Database::utiliserBase('test');
if (Database::nomConnecte() !== 'kipilo_test') {
    fwrite(STDERR, "Refus : les tests ne tournent que sur kipilo_test.\n");
    exit(1);
}

reinitialiser_base_test();

foreach (glob(__DIR__ . '/*_test.php') ?: [] as $fichier) {
    require $fichier;
}

$filtre = $argv[1] ?? '';
$reussis = 0;
$echecs = [];
$debut = microtime(true);

foreach ($GLOBALS['__tests'] as [$nom, $fn]) {
    if ($filtre !== '' && !str_contains($nom, $filtre)) {
        continue;
    }
    $_SESSION = [];
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    Auth::oublierCache();
    Droits::oublierCache();
    Mailer::$dernier = null;
    try {
        $fn();
        $reussis++;
        echo "  OK     $nom\n";
    } catch (Throwable $e) {
        $echecs[] = $nom;
        $detail = $e instanceof EchecTest ? $e->getMessage()
            : get_class($e) . ' : ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
        echo "  ECHEC  $nom\n         $detail\n";
    }
}

printf("\n%d reussi(s), %d echec(s) en %.1f s\n", $reussis, count($echecs), microtime(true) - $debut);
exit($echecs === [] ? 0 : 1);
