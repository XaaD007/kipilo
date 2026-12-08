<?php
return [
    'choisir'            => ['acces' => 'connecte', 'GET' => 'formChoisir', 'POST' => 'choisir'],
    'creer'              => ['acces' => 'connecte', 'GET' => 'formCreer', 'POST' => 'creer'],
    'index'              => ['acces' => 'connecte', 'GET' => 'fiche'],
    'fiche'              => ['acces' => 'connecte', 'GET' => 'fiche'],
    'modifier'           => ['acces' => 'connecte', 'GET' => 'formModifier', 'POST' => 'modifier'],
    'equipe'             => ['acces' => 'connecte', 'GET' => 'equipe'],
    'inviter'            => ['acces' => 'connecte', 'POST' => 'inviter'],
    'role'               => ['acces' => 'connecte', 'POST' => 'role'],
    'retirer'            => ['acces' => 'connecte', 'POST' => 'retirer'],
    'annuler_invitation' => ['acces' => 'connecte', 'POST' => 'annulerInvitation'],
    'invitation'         => ['acces' => 'public',   'GET' => 'formInvitation', 'POST' => 'accepterInvitation'],
    'accepter'           => ['acces' => 'connecte', 'POST' => 'accepter'],
];
