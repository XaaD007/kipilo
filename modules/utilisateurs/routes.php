<?php
return [
    'index'               => ['acces' => 'invite',   'GET' => 'formConnexion'],
    'connexion'           => ['acces' => 'invite',   'GET' => 'formConnexion',   'POST' => 'connecter'],
    'inscription'         => ['acces' => 'invite',   'GET' => 'formInscription', 'POST' => 'inscrire'],
    'inscription_envoyee' => ['acces' => 'invite',   'GET' => 'inscriptionEnvoyee'],
    'confirmer'           => ['acces' => 'public',   'GET' => 'formConfirmer',   'POST' => 'confirmer'],
    'mdp_oublie'          => ['acces' => 'invite',   'GET' => 'formMdpOublie',   'POST' => 'mdpOublie'],
    'mdp_nouveau'         => ['acces' => 'public',   'GET' => 'formMdpNouveau',  'POST' => 'mdpNouveau'],
    'deconnexion'         => ['acces' => 'connecte', 'POST' => 'deconnexion'],
];
