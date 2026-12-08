<?php
declare(strict_types=1);

// Applique les migrations en attente.
//   Base de test : C:\xampp\php\php.exe scripts\migrer.php --base=test
//   Base réelle  : C:\xampp\php\php.exe scripts\migrer.php --base=reel --sauvegarde-faite
//                  (uniquement APRÈS avoir lancé scripts\sauvegarder_reel.ps1)
//   Voir seulement ce qui est en attente : ajouter --liste

use Kipilo\Core\Database;
use Kipilo\Core\Migrations;

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

$options = getopt('', ['base:', 'sauvegarde-faite', 'liste']);
$base = $options['base'] ?? '';
if (!in_array($base, ['test', 'reel'], true)) {
    fwrite(STDERR, "Indiquez --base=test ou --base=reel\n");
    exit(1);
}

Database::utiliserBase($base);
echo 'Base connectee : ' . Database::nomConnecte() . "\n";

$attente = Migrations::enAttente();
if ($attente === []) {
    echo "Aucune migration en attente.\n";
    exit(0);
}
echo "En attente :\n  - " . implode("\n  - ", $attente) . "\n";
if (isset($options['liste'])) {
    exit(0);
}

if ($base === 'reel' && !isset($options['sauvegarde-faite'])) {
    fwrite(STDERR, "Refus : lancez d'abord scripts\\sauvegarder_reel.ps1, puis relancez avec --sauvegarde-faite\n");
    exit(1);
}

Migrations::appliquer(static function (string $v): void {
    echo "  OK $v\n";
});
echo "Termine.\n";
