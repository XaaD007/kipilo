<?php
declare(strict_types=1);

// Recrée kipilo_test (structure + données inventées). N'agit JAMAIS sur kipilo_reel.
// Utilisation : C:\xampp\php\php.exe scripts\reinitialiser_test.php

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
require KIPILO_RACINE . '/database/donnees_test.php';

reinitialiser_base_test();
echo "kipilo_test reinitialisee. Comptes de test : *@kipilo.test, mot de passe : " . MDP_TEST . "\n";
