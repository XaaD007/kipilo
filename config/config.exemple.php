<?php
// Modele de configuration. Copier en config.php (hors Git) et remplir les valeurs.
return [
    'env'  => 'local',               // 'local' ou 'production'
    // Base utilisee par le site : 'test' (donnees inventees) ou 'reel' (vraies donnees).
    // Les tests automatiques utilisent TOUJOURS 'test', quelle que soit cette valeur.
    'base' => 'test',
    'bases' => [
        'test' => [
            'hote' => '127.0.0.1', 'port' => 3306, 'nom' => 'kipilo_test',
            'utilisateur' => 'kipilo_test_user', 'mot_de_passe' => 'A_REMPLIR',
        ],
        'reel' => [
            'hote' => '127.0.0.1', 'port' => 3306, 'nom' => 'kipilo_reel',
            'utilisateur' => 'kipilo_reel_user', 'mot_de_passe' => 'A_REMPLIR',
        ],
    ],
    'url_base'        => 'http://localhost',
    'cle_chiffrement' => 'A_REMPLIR', // 32 octets aleatoires encodes en base64
    'mail'   => ['mode' => 'fichier'],  // 'fichier' en local (aucun envoi reel), 'smtp' en production
    'peppol' => ['mode' => 'factice'],  // 'factice' en local (aucun envoi reel)
];
