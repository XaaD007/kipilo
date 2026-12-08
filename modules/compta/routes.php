<?php
return [
    'index'          => ['acces' => 'connecte', 'GET' => 'tableauDeBord'],
    'journal'        => ['acces' => 'connecte', 'GET' => 'journal'],
    'journal_export' => ['acces' => 'connecte', 'GET' => 'journalExport'],
    'operation'      => ['acces' => 'connecte', 'GET' => 'formOperation', 'POST' => 'enregistrerOperation'],
    'supprimer'      => ['acces' => 'connecte', 'POST' => 'supprimer'],
    'comptes'        => ['acces' => 'connecte', 'GET' => 'comptes', 'POST' => 'enregistrerCompte'],
    'solde'          => ['acces' => 'connecte', 'POST' => 'solde'],
    'categories'     => ['acces' => 'connecte', 'GET' => 'categories', 'POST' => 'enregistrerCategorie'],
    'rapport'        => ['acces' => 'connecte', 'GET' => 'rapport'],
    'rapport_export' => ['acces' => 'connecte', 'GET' => 'rapportExport'],
    'cloturer'       => ['acces' => 'connecte', 'POST' => 'cloturer'],
    'rouvrir'        => ['acces' => 'connecte', 'POST' => 'rouvrir'],
];
