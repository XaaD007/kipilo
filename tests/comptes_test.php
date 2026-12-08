<?php
declare(strict_types=1);

use Kipilo\Core\Database;
use Kipilo\Core\Mailer;
use Kipilo\Module\Utilisateurs\Comptes;

const MDP_OK = 'une phrase assez longue';

test('inscription : crée un compte non confirmé et envoie le lien de confirmation', function () {
    $erreurs = Comptes::inscrire('Marie', 'Dupont', '  Marie.Dupont@Kipilo.TEST ', MDP_OK, MDP_OK, '10.0.0.1');
    verifier_egal([], $erreurs);
    $u = Database::ligne('SELECT * FROM utilisateurs WHERE email = ?', ['marie.dupont@kipilo.test']);
    verifier_vrai($u !== null, 'E-mail enregistré en minuscules, sans espaces');
    verifier_egal(null, $u['email_confirme_le']);
    verifier_vrai(password_verify(MDP_OK, $u['mot_de_passe_hash']), 'Mot de passe haché');
    verifier_vrai($u['mot_de_passe_hash'] !== MDP_OK);
    verifier_egal('marie.dupont@kipilo.test', Mailer::$dernier['a']);
    verifier_contient('a=confirmer', Mailer::$dernier['texte']);
});

test('inscription : le jeton est stocké haché, pas en clair', function () {
    Comptes::inscrire('Paul', 'Jeton', 'paul.jeton@kipilo.test', MDP_OK, MDP_OK, '10.0.0.2');
    $jeton = jeton_du_mail(Mailer::$dernier['texte']);
    verifier_egal(0, (int) Database::valeur('SELECT COUNT(*) FROM jetons WHERE jeton_hash = ?', [$jeton]));
    verifier_egal(1, (int) Database::valeur('SELECT COUNT(*) FROM jetons WHERE jeton_hash = ?', [hash('sha256', $jeton)]));
});

test('inscription : champs invalides refusés', function () {
    $e = Comptes::inscrire('', '', 'pas-un-email', 'court', 'court', '10.0.0.3');
    verifier_vrai(isset($e['prenom'], $e['nom'], $e['email'], $e['mot_de_passe']));
    $e = Comptes::inscrire('A', 'B', 'ab@kipilo.test', MDP_OK, MDP_OK . 'x', '10.0.0.3');
    verifier_vrai(isset($e['mot_de_passe2']), 'Mots de passe différents');
    $e = Comptes::inscrire('A', 'B', 'abcdefghij@kipilo.test', 'abcdefghij@kipilo.test', 'abcdefghij@kipilo.test', '10.0.0.3');
    verifier_vrai(isset($e['mot_de_passe']), 'Mot de passe = e-mail refusé');
    verifier_egal(0, (int) Database::valeur("SELECT COUNT(*) FROM utilisateurs WHERE email LIKE 'ab%'"));
});

test('inscription : adresse déjà utilisée -> pas de doublon, même réponse, e-mail d\'avertissement', function () {
    $avant = (int) Database::valeur('SELECT COUNT(*) FROM utilisateurs');
    $erreurs = Comptes::inscrire('Autre', 'Personne', 'ADMIN@kipilo.test', MDP_OK, MDP_OK, '10.0.0.4');
    verifier_egal([], $erreurs, 'Aucune erreur visible (on ne révèle pas les comptes existants)');
    verifier_egal($avant, (int) Database::valeur('SELECT COUNT(*) FROM utilisateurs'));
    verifier_egal(t('mail.compte_existant.sujet'), Mailer::$dernier['sujet']);
});

test('inscription : limitée à 5 par heure depuis la même IP', function () {
    for ($i = 1; $i <= 5; $i++) {
        verifier_egal([], Comptes::inscrire('Robot', "N$i", "robot$i@kipilo.test", MDP_OK, MDP_OK, '10.9.9.9'));
    }
    $e = Comptes::inscrire('Robot', 'N6', 'robot6@kipilo.test', MDP_OK, MDP_OK, '10.9.9.9');
    verifier_vrai(isset($e['general']));
    verifier_egal(null, Database::valeur('SELECT id FROM utilisateurs WHERE email = ?', ['robot6@kipilo.test']));
});

test('confirmation : le lien confirme le compte, une seule fois', function () {
    Comptes::inscrire('Claire', 'Lien', 'claire.lien@kipilo.test', MDP_OK, MDP_OK, '10.0.0.5');
    $jeton = jeton_du_mail(Mailer::$dernier['texte']);
    verifier_vrai(Comptes::confirmerEmail($jeton));
    verifier_vrai(Database::valeur('SELECT email_confirme_le FROM utilisateurs WHERE email = ?', ['claire.lien@kipilo.test']) !== null);
    verifier_faux(Comptes::confirmerEmail($jeton), 'Jeton déjà utilisé');
    verifier_faux(Comptes::confirmerEmail('nimportequoi'));
    verifier_faux(Comptes::confirmerEmail(str_repeat('a', 64)));
});

test('confirmation : un lien expiré est refusé', function () {
    Comptes::inscrire('Eva', 'Expire', 'eva.expire@kipilo.test', MDP_OK, MDP_OK, '10.0.0.6');
    $jeton = jeton_du_mail(Mailer::$dernier['texte']);
    Database::requete('UPDATE jetons SET expire_le = ? WHERE jeton_hash = ?', ['2000-01-01 00:00:00', hash('sha256', $jeton)]);
    verifier_faux(Comptes::confirmerEmail($jeton));
});

test('connexion : bon mot de passe -> succès', function () {
    $r = Comptes::connecter('Admin@Kipilo.test', MDP_TEST, '10.1.0.1');
    verifier_vrai($r['ok']);
    verifier_egal('admin@kipilo.test', $r['utilisateur']['email']);
    verifier_vrai(Database::valeur('SELECT derniere_connexion FROM utilisateurs WHERE email = ?', ['admin@kipilo.test']) !== null);
});

test('connexion : mauvais mot de passe ou compte inconnu -> même message', function () {
    verifier_egal('identifiants', Comptes::connecter('admin@kipilo.test', 'mauvais mot de passe', '10.1.0.2')['erreur']);
    verifier_egal('identifiants', Comptes::connecter('inconnu@kipilo.test', MDP_TEST, '10.1.0.2')['erreur']);
});

test('connexion : compte non confirmé refusé, lien renvoyé', function () {
    $r = Comptes::connecter('nonconfirme@kipilo.test', MDP_TEST, '10.1.0.3');
    verifier_egal('non_confirme', $r['erreur']);
    verifier_egal('nonconfirme@kipilo.test', Mailer::$dernier['a']);
});

test('connexion : compte suspendu refusé', function () {
    verifier_egal('suspendu', Comptes::connecter('suspendu@kipilo.test', MDP_TEST, '10.1.0.4')['erreur']);
});

test('connexion : bloquée après 5 échecs pour la même adresse', function () {
    for ($i = 0; $i < 5; $i++) {
        Comptes::connecter('lecteur@kipilo.test', 'mauvais', '10.1.1.' . $i);
    }
    $r = Comptes::connecter('lecteur@kipilo.test', MDP_TEST, '10.1.1.99');
    verifier_egal('trop_tentatives', $r['erreur'], 'Même le bon mot de passe est refusé pendant le blocage');
});

test('mot de passe oublié : adresse inconnue -> aucun e-mail', function () {
    Comptes::demanderReinitialisation('personne@kipilo.test', '10.2.0.1');
    verifier_egal(null, Mailer::$dernier);
});

test('mot de passe oublié : lien reçu, nouveau mot de passe actif, lien à usage unique', function () {
    Comptes::demanderReinitialisation('secretaire@kipilo.test', '10.2.0.2');
    verifier_egal('secretaire@kipilo.test', Mailer::$dernier['a']);
    $jeton = jeton_du_mail(Mailer::$dernier['texte']);

    verifier_vrai(isset(Comptes::reinitialiserMotDePasse($jeton, 'court', 'court')['mot_de_passe']));
    verifier_egal([], Comptes::reinitialiserMotDePasse($jeton, 'nouveau mot de passe 2026', 'nouveau mot de passe 2026'));

    verifier_vrai(Comptes::connecter('secretaire@kipilo.test', 'nouveau mot de passe 2026', '10.2.0.2')['ok']);
    verifier_egal('identifiants', Comptes::connecter('secretaire@kipilo.test', MDP_TEST, '10.2.0.3')['erreur'], 'Ancien mot de passe refusé');
    verifier_vrai(isset(Comptes::reinitialiserMotDePasse($jeton, 'encore un autre mdp', 'encore un autre mdp')['general']), 'Lien déjà utilisé');
});

test('mot de passe oublié : une nouvelle demande annule le lien précédent', function () {
    Comptes::demanderReinitialisation('tresorier@kipilo.test', '10.2.0.4');
    $ancien = jeton_du_mail(Mailer::$dernier['texte']);
    Comptes::demanderReinitialisation('tresorier@kipilo.test', '10.2.0.4');
    $nouveau = jeton_du_mail(Mailer::$dernier['texte']);
    verifier_egal(null, Comptes::jetonValide('mot_de_passe', $ancien));
    verifier_vrai(Comptes::jetonValide('mot_de_passe', $nouveau) !== null);
});

test('mot de passe oublié : limité à 3 demandes par heure et par adresse', function () {
    for ($i = 0; $i < 3; $i++) {
        Comptes::demanderReinitialisation('nouveau@kipilo.test', '10.2.1.' . $i);
    }
    Mailer::$dernier = null;
    Comptes::demanderReinitialisation('nouveau@kipilo.test', '10.2.1.9');
    verifier_egal(null, Mailer::$dernier);
});
