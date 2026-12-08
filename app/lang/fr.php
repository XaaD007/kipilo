<?php
// Textes de l'interface en français. Paramètres : {nom}. (nl.php viendra plus tard.)
return [
    'oui' => 'Oui',
    'non' => 'Non',

    // Menu et pied de page
    'menu.ouvrir'       => 'Ouvrir le menu',
    'menu.accueil'      => 'Accueil',
    'menu.superadmin'   => 'Administration plateforme',
    'menu.deconnexion'  => 'Se déconnecter',
    'menu.changer_asbl' => "Changer d'ASBL",
    'pied.local'        => 'Version locale – base : {base}',

    // Rôles
    'role.admin'      => 'Administrateur',
    'role.tresorier'  => 'Trésorier',
    'role.secretaire' => 'Secrétaire',
    'role.lecteur'    => 'Lecteur',

    // Champs
    'champ.obligatoire'          => 'Ce champ est obligatoire.',
    'champ.email_invalide'       => "Cette adresse e-mail n'est pas valide.",
    'champ.email'                => 'Adresse e-mail',
    'champ.mot_de_passe'         => 'Mot de passe',
    'champ.mot_de_passe2'        => 'Répétez le mot de passe',
    'champ.nouveau_mot_de_passe' => 'Nouveau mot de passe',
    'champ.prenom'               => 'Prénom',
    'champ.nom'                  => 'Nom',
    'champ.denomination'         => 'Dénomination',
    'champ.numero_entreprise'    => "N° d'entreprise",

    // Connexion
    'connexion.titre'         => 'Connexion',
    'connexion.bouton'        => 'Se connecter',
    'connexion.mdp_oublie'    => 'Mot de passe oublié ?',
    'connexion.pas_de_compte' => 'Pas encore de compte ?',
    'connexion.inscrire'      => 'Inscrire mon ASBL',
    'connexion.retour'        => 'Retour à la connexion',
    'connexion.requise'       => 'Veuillez vous connecter pour accéder à cette page.',
    'connexion.bienvenue'     => 'Bonjour {prenom}, vous êtes connecté.',
    'connexion.erreur.identifiants'    => 'Adresse e-mail ou mot de passe incorrect.',
    'connexion.erreur.trop_tentatives' => 'Trop de tentatives. Réessayez dans 15 minutes.',
    'connexion.erreur.non_confirme'    => "Votre adresse e-mail n'est pas encore confirmée. Nous venons de vous renvoyer le lien de confirmation.",
    'connexion.erreur.suspendu'        => 'Ce compte est suspendu. Contactez le support de Kipilo.',
    'deconnexion.ok'          => 'Vous êtes déconnecté.',
    'session.expiree'         => 'Votre session a expiré après une longue inactivité. Veuillez vous reconnecter.',

    // Inscription
    'inscription.titre'       => 'Créer un compte',
    'inscription.intro'       => "Créez votre compte personnel. Vous pourrez ensuite enregistrer votre ASBL ou rejoindre celle qui vous invite.",
    'inscription.bouton'      => 'Créer mon compte',
    'inscription.deja_compte' => 'Vous avez déjà un compte ?',
    'inscription.envoyee.titre' => 'Vérifiez votre boîte e-mail',
    'inscription.envoyee.texte' => "Si l'adresse indiquée est valide, vous allez recevoir un e-mail. Cliquez sur le lien qu'il contient pour activer votre compte (valable 48 heures).",

    // Confirmation de l'adresse
    'confirmer.titre'    => 'Confirmer mon adresse e-mail',
    'confirmer.texte'    => 'Cliquez sur le bouton pour activer votre compte.',
    'confirmer.bouton'   => 'Confirmer mon adresse',
    'confirmer.ok'       => 'Votre adresse est confirmée. Vous pouvez vous connecter.',
    'confirmer.invalide' => "Ce lien n'est plus valable (déjà utilisé ou expiré). Connectez-vous : un nouveau lien vous sera envoyé si nécessaire.",

    // Mot de passe
    'mdp.regle'          => 'Au moins 10 caractères. Une phrase facile à retenir fonctionne très bien.',
    'mdp.trop_court'     => 'Le mot de passe doit contenir au moins {min} caractères.',
    'mdp.trop_long'      => 'Le mot de passe ne peut pas dépasser {max} caractères.',
    'mdp.egal_email'     => 'Le mot de passe ne peut pas être votre adresse e-mail.',
    'mdp.differents'     => 'Les deux mots de passe ne sont pas identiques.',
    'mdp.lien_invalide'  => "Ce lien n'est plus valable (déjà utilisé ou expiré). Faites une nouvelle demande.",
    'mdp.oublie.titre'   => 'Mot de passe oublié',
    'mdp.oublie.intro'   => 'Indiquez votre adresse e-mail : nous vous enverrons un lien pour choisir un nouveau mot de passe.',
    'mdp.oublie.bouton'  => 'Envoyer le lien',
    'mdp.oublie.envoye'  => "Si un compte existe pour cette adresse, un e-mail vient d'être envoyé. Le lien est valable 1 heure.",
    'mdp.nouveau.titre'  => 'Choisir un nouveau mot de passe',
    'mdp.nouveau.bouton' => 'Enregistrer le mot de passe',
    'mdp.nouveau.ok'     => 'Votre mot de passe a été modifié. Vous pouvez vous connecter.',

    // E-mails
    'mail.confirmation.sujet' => 'Kipilo – confirmez votre adresse e-mail',
    'mail.confirmation.texte' => "Bonjour {prenom},\n\nPour activer votre compte Kipilo, ouvrez ce lien (valable 48 heures) :\n{lien}\n\nSi vous n'avez pas demandé de compte, ignorez simplement ce message.\n\nL'équipe Kipilo",
    'mail.compte_existant.sujet' => 'Kipilo – vous avez déjà un compte',
    'mail.compte_existant.texte' => "Bonjour {prenom},\n\nQuelqu'un (sans doute vous) a essayé de créer un compte Kipilo avec cette adresse, mais un compte existe déjà.\nSi vous avez oublié votre mot de passe : {lien}\n\nSi ce n'était pas vous, ignorez ce message.\n\nL'équipe Kipilo",
    'mail.mdp.sujet' => 'Kipilo – nouveau mot de passe',
    'mail.mdp.texte' => "Bonjour {prenom},\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable 1 heure) :\n{lien}\n\nSi vous n'avez rien demandé, ignorez ce message : votre mot de passe actuel reste valable.\n\nL'équipe Kipilo",

    // Accueil
    'accueil.bonjour'            => 'Bonjour {prenom}',
    'accueil.votre_role'         => 'Votre rôle',
    'accueil.bientot'            => 'Bientôt disponible',
    'accueil.aucune_asbl.titre'  => 'Aucune ASBL pour le moment',
    'accueil.aucune_asbl.texte'  => "Vous ne faites encore partie d'aucune ASBL. Bientôt, vous pourrez enregistrer la vôtre ici, ou être invité par l'administrateur d'une ASBL.",
    'module.membres'             => 'Membres',
    'module.membres.description' => 'Registre des membres et cotisations',
    'module.compta'              => 'Comptabilité',
    'module.compta.description'  => 'Recettes, dépenses et soldes',
    'module.import'              => 'Import',
    'module.import.description'  => 'Importer des membres ou des opérations (CSV)',

    // ASBL
    'asbl.choisir.titre' => 'Choisir une ASBL',

    // Super-admin
    'superadmin.intro'               => 'Comptes et ASBL inscrits sur la plateforme. Les données internes des ASBL (membres, comptabilité) ne sont pas visibles ici.',
    'superadmin.asbl'                => 'ASBL',
    'superadmin.utilisateurs'        => 'Utilisateurs',
    'superadmin.nb_utilisateurs'     => 'Utilisateurs',
    'superadmin.nb_asbl'             => 'ASBL',
    'superadmin.creee_le'            => 'Créée le',
    'superadmin.confirme'            => 'E-mail confirmé',
    'superadmin.derniere_connexion'  => 'Dernière connexion',
    'superadmin.suspendre'           => 'Suspendre',
    'superadmin.reactiver'           => 'Réactiver',
    'superadmin.confirmer_suspendre' => 'Confirmer la suspension ?',
    'superadmin.confirmer_reactiver' => 'Confirmer la réactivation ?',
    'superadmin.pas_soi_meme'        => 'Vous ne pouvez pas suspendre votre propre compte.',
    'superadmin.utilisateur_suspendu'=> 'Le compte a été suspendu.',
    'superadmin.utilisateur_reactive'=> 'Le compte a été réactivé.',
    'superadmin.asbl_suspendue'      => "L'ASBL a été suspendue.",
    'superadmin.asbl_reactivee'      => "L'ASBL a été réactivée.",

    // Erreurs
    'erreur.titre'        => 'Oups',
    'erreur.retour'       => "Retour à l'accueil",
    'erreur.introuvable'  => "Cette page n'existe pas.",
    'erreur.acces_refuse' => "Vous n'avez pas les droits nécessaires pour cette page.",
    'erreur.pas_d_asbl'   => "Choisissez d'abord une ASBL.",
    'erreur.csrf'         => 'Le formulaire a expiré. Revenez en arrière, rechargez la page et réessayez.',
    'erreur.interne'      => 'Une erreur inattendue est survenue. Réessayez plus tard.',
    'erreur.trop_tentatives' => 'Trop de tentatives depuis votre connexion. Réessayez plus tard.',
];
