<?php
declare(strict_types=1);

use Kipilo\Core\AccesRefuse;
use Kipilo\Core\Auth;
use Kipilo\Core\Database;
use Kipilo\Core\Droits;
use Kipilo\Module\Superadmin\Depot as SuperadminDepot;

test('droits : matrice des rôles', function () {
    verifier_vrai(Droits::roleAutorise('admin', 'asbl.modifier'));
    verifier_faux(Droits::roleAutorise('tresorier', 'asbl.modifier'));
    verifier_vrai(Droits::roleAutorise('tresorier', 'compta.modifier'));
    verifier_faux(Droits::roleAutorise('secretaire', 'compta.modifier'));
    verifier_vrai(Droits::roleAutorise('secretaire', 'membres.modifier'));
    verifier_faux(Droits::roleAutorise('tresorier', 'membres.modifier'));
    verifier_vrai(Droits::roleAutorise('lecteur', 'compta.voir'));
    foreach (['asbl.modifier', 'membres.modifier', 'compta.modifier', 'cotisations.modifier', 'import.membres', 'import.operations'] as $p) {
        verifier_faux(Droits::roleAutorise('lecteur', $p), "Lecteur ne peut pas : $p");
    }
    verifier_exception(InvalidArgumentException::class, fn () => Droits::roleAutorise('admin', 'permission.inventee'));
});

test('droits : liste des ASBL d\'un utilisateur (sans les suspendues)', function () {
    $uid = connecter_comme('admin@kipilo.test');
    $noms = array_column(Droits::asblsDe($uid), 'denomination');
    verifier_egal(['Club Photo Namur', 'Les Amis du Parc'], $noms);
});

test('droits : choisir une ASBL dont on est membre -> rôle correct', function () {
    connecter_comme('admin@kipilo.test');
    verifier_vrai(Droits::choisirAsbl(asbl_id('Club Photo Namur')));
    verifier_egal('lecteur', Droits::asblActive()['role']);
    verifier_faux(Droits::peut('asbl.modifier'), 'Admin ailleurs mais lecteur ici');
    verifier_vrai(Droits::choisirAsbl(asbl_id('Les Amis du Parc')));
    verifier_vrai(Droits::peut('asbl.modifier'));
});

test('droits : impossible de choisir une ASBL dont on n\'est pas membre', function () {
    connecter_comme('tresorier@kipilo.test');
    verifier_faux(Droits::choisirAsbl(asbl_id('Club Photo Namur')));
    verifier_egal(null, Droits::asblActive());
});

test('droits : une ASBL forcée dans la session sans en être membre est ignorée', function () {
    connecter_comme('tresorier@kipilo.test');
    $_SESSION['asbl_id'] = asbl_id('Club Photo Namur');
    Droits::oublierCache();
    verifier_egal(null, Droits::asblActive());
    verifier_exception(AccesRefuse::class, fn () => Droits::exiger('compta.voir'));
    verifier_exception(AccesRefuse::class, fn () => Droits::asblId());
});

test('droits : ASBL suspendue inaccessible, même pour son admin', function () {
    connecter_comme('admin@kipilo.test');
    verifier_faux(Droits::choisirAsbl(asbl_id('ASBL Fermée (suspendue)')));
});

test('droits : exiger() refuse un rôle insuffisant', function () {
    connecter_comme('lecteur@kipilo.test');
    Droits::choisirAsbl(asbl_id('Les Amis du Parc'));
    Droits::exiger('membres.voir');
    verifier_exception(AccesRefuse::class, fn () => Droits::exiger('membres.modifier'));
});

test('droits : super-admin reconnu, utilisateur normal non', function () {
    connecter_comme('super@kipilo.test');
    verifier_vrai(Auth::estSuperAdmin());
    connecter_comme('admin@kipilo.test');
    verifier_faux(Auth::estSuperAdmin());
});

test('droits : le super-admin n\'accède pas aux ASBL dont il n\'est pas membre', function () {
    connecter_comme('super@kipilo.test');
    verifier_egal([], Droits::asblsDe((int) Auth::id()));
    verifier_faux(Droits::choisirAsbl(asbl_id('Les Amis du Parc')));
});

test('super-admin : suspendre un compte le déconnecte immédiatement', function () {
    $uid = connecter_comme('nouveau@kipilo.test');
    verifier_vrai(Auth::estConnecte());
    verifier_faux(SuperadminDepot::basculerUtilisateur($uid), 'Nouvel état : inactif');
    Auth::oublierCache();
    verifier_faux(Auth::estConnecte(), 'Session refusée à la requête suivante');
    verifier_vrai(SuperadminDepot::basculerUtilisateur($uid), 'Réactivé');
});

test('super-admin : suspendre une ASBL la retire de l\'ASBL active', function () {
    connecter_comme('tresorier@kipilo.test');
    $id = asbl_id('Les Amis du Parc');
    verifier_vrai(Droits::choisirAsbl($id));
    verifier_vrai(SuperadminDepot::basculerAsbl($id), 'Nouvel état : suspendue');
    Droits::oublierCache();
    verifier_egal(null, Droits::asblActive());
    verifier_faux(SuperadminDepot::basculerAsbl($id), 'Réactivée');
    verifier_egal(null, SuperadminDepot::basculerAsbl(999999));
});

test('super-admin : les listes ne contiennent que comptes et ASBL', function () {
    $u = SuperadminDepot::utilisateurs();
    verifier_vrai(count($u) >= 8);
    verifier_faux(array_key_exists('mot_de_passe_hash', $u[0]), 'Jamais de hash de mot de passe dans la liste');
    verifier_vrai(count(SuperadminDepot::asbls()) >= 3);
});
