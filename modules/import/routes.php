<?php
return [
    'index'           => ['acces' => 'connecte', 'GET' => 'index'],
    'envoyer'         => ['acces' => 'connecte', 'POST' => 'envoyer'],
    'correspondances' => ['acces' => 'connecte', 'GET' => 'formCorrespondances', 'POST' => 'correspondances'],
    'apercu'          => ['acces' => 'connecte', 'GET' => 'apercu'],
    'valider'         => ['acces' => 'connecte', 'POST' => 'valider'],
    'annuler'         => ['acces' => 'connecte', 'POST' => 'annuler'],
];
