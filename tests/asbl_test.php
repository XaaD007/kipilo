<?php
declare(strict_types=1);

use Kipilo\Core\Database;
use Kipilo\Core\Droits;
use Kipilo\Core\Mailer;
use Kipilo\Core\Modules;
use Kipilo\Core\Validation;
use Kipilo\Module\Asbl\Asbls;
use Kipilo\Module\Asbl\Depot;
use Kipilo\Module\Asbl\Equipe;
use Kipilo\Module\Asbl\Exercices;

function fiche_valide(array $surcharge = []): array
{
    return $surcharge + [
        'denomination' => 'Les Joyeux Randonneurs', 'numero_entreprise' => '', 'siege_rue' => 'Rue du Bois 12',
        'siege_code_postal' => '4000', 'siege_localite' => 'Liège', 'email' => '', 'iban' => '',
        'statut_tva' => 'non_assujettie', 'exercice_debut_mois' => '1', 'exercice_debut_jour' => '1',
    ];
}

function utilisateur(string $email): array
{
    return Database::ligne('SELECT * FROM utilisateurs WHERE email = ?', [$email]);
}

// ---- Validation --------------------------------------------------------------------------

test('validation : numéro d\'entreprise belge (BCE) avec contrôle modulo 97', function () {
    verifier_egal('0123.456.749', Validation::numeroEntreprise('0123456749'));
    verifier_egal('0123.456.749', Validation::numeroEntreprise('BE 0123.456.749'));
    verifier_egal('0123.456.749', Validation::numeroEntreprise('123456749'), 'Ancien format à 9 chiffres');
    verifier_egal(null, Validation::numeroEntreprise('0123.456.789'), 'Chiffres de contrôle faux');
    verifier_egal(null, Validation::numeroEntreprise('2123.456.749'), 'Doit commencer par 0 ou 1');
    verifier_egal(null, Validation::numeroEntreprise('abc'));
});

test('validation : IBAN', function () {
    verifier_egal('BE68539007547034', Validation::iban('be68 5390 0754 7034'));
    verifier_egal(null, Validation::iban('BE68 5390 0754 7035'), 'Contrôle faux');
    verifier_egal(null, Validation::iban('BE68 5390 0754'), 'Trop court pour la Belgique');
    verifier_egal('FR1420041010050500013M02606', Validation::iban('FR14 2004 1010 0505 0001 3M02 606'));
    verifier_egal('BE68 5390 0754 7034', format_iban('BE68539007547034'));
});

// ---- Exercices ---------------------------------------------------------------------------

test('exercices : calcul du début, de la fin et du libellé', function () {
    verifier_egal('2026-06-01', Exercices::debutContenant('2026-12-08', 6, 1));
    verifier_egal('2025-06-01', Exercices::debutContenant('2026-05-31', 6, 1));
    verifier_egal('2027-05-31', Exercices::finPour('2026-06-01', 6, 1));
    verifier_egal('2026-12-31', Exercices::finPour('2026-01-01', 1, 1));
    verifier_egal('2026-2027', Exercices::libelle('2026-06-01', '2027-05-31'));
    verifier_egal('2026', Exercices::libelle('2026-01-01', '2026-12-31'));
    verifier_vrai(Exercices::dateValide(6, 1));
    verifier_faux(Exercices::dateValide(2, 29), '29 février refusé');
    verifier_faux(Exercices::dateValide(4, 31));
    verifier_faux(Exercices::dateValide(13, 1));
});

test('exercices : création = exercice en cours + précédent (début au 1er juin)', function () {
    $uid = connecter_comme('nouveau@kipilo.test');
    [$id] = Asbls::creer(fiche_valide(['denomination' => 'Exercice Juin', 'exercice_debut_mois' => '6']), $uid, '2026-12-08');
    $ex = Database::lignes('SELECT libelle, date_debut, date_fin FROM exercices WHERE asbl_id = ? ORDER BY date_debut', [$id]);
    verifier_egal([
        ['libelle' => '2025-2026', 'date_debut' => '2025-06-01', 'date_fin' => '2026-05-31'],
        ['libelle' => '2026-2027', 'date_debut' => '2026-06-01', 'date_fin' => '2027-05-31'],
    ], $ex);
    verifier_egal('2026-2027', Exercices::courant($id, '2026-12-08')['libelle']);
});

test('exercices : un changement de date de début crée un exercice de transition, sans toucher aux anciens', function () {
    $uid = connecter_comme('nouveau@kipilo.test');
    [$id] = Asbls::creer(fiche_valide(['denomination' => 'Exercice Change']), $uid, '2026-03-15');
    // Exercices 2025 et 2026 (année civile). On passe à un début au 1er juillet.
    Database::requete('UPDATE asbl SET exercice_debut_mois = 7 WHERE id = ?', [$id]);
    Exercices::assurerJusqua($id, '2028-01-10');
    $ex = Database::lignes('SELECT libelle, date_debut, date_fin FROM exercices WHERE asbl_id = ? ORDER BY date_debut', [$id]);
    verifier_egal(['2025', '2026', '2027', '2027-2028'], array_column($ex, 'libelle'));
    verifier_egal(['2027-01-01', '2027-06-30'], [$ex[2]['date_debut'], $ex[2]['date_fin']], 'Transition de 6 mois');
    verifier_egal(['2027-07-01', '2028-06-30'], [$ex[3]['date_debut'], $ex[3]['date_fin']]);
});

// ---- Fiche ASBL --------------------------------------------------------------------------

test('fiche : création -> le créateur devient administrateur, essai de 30 jours, audit', function () {
    $uid = connecter_comme('nouveau@kipilo.test');
    [$id, $e] = Asbls::creer(fiche_valide([
        'denomination' => 'Les Joyeux Randonneurs', 'numero_entreprise' => '0458 123 476',
        'iban' => 'BE68539007547034', 'email' => 'Contact@Randonneurs.test',
    ]), $uid, '2026-12-08');
    verifier_egal([], $e);
    verifier_egal('0458.123.476', Depot::parId($id)['numero_entreprise']);
    verifier_egal('admin', Depot::roleDe($id, $uid));
    $a = Depot::parId($id);
    verifier_egal('BE68539007547034', $a['iban']);
    verifier_egal('contact@randonneurs.test', $a['email']);
    verifier_vrai(Modules::actif($id, 'compta', '2026-12-08'), 'Essai actif');
    verifier_vrai(Modules::actif($id, 'compta', '2027-01-06'), 'Dernier jour d\'essai (30 jours)');
    verifier_faux(Modules::actif($id, 'compta', '2027-01-07'), 'Essai terminé');
    verifier_vrai(Modules::actif($id, 'membres', '2030-01-01'), 'Membres toujours gratuit');
    verifier_egal(1, (int) Database::valeur("SELECT COUNT(*) FROM journal_audit WHERE action = 'asbl.creation' AND asbl_id = ?", [$id]));
});

test('fiche : champs invalides refusés, rien n\'est créé', function () {
    $uid = connecter_comme('nouveau@kipilo.test');
    $avant = (int) Database::valeur('SELECT COUNT(*) FROM asbl');
    [$id, $e] = Asbls::creer(fiche_valide([
        'denomination' => '  ', 'numero_entreprise' => '0123.456.789', 'siege_code_postal' => '40000',
        'email' => 'pas-un-email', 'iban' => 'BE00 1234', 'statut_tva' => 'inventé', 'exercice_debut_mois' => '2', 'exercice_debut_jour' => '30',
    ]), $uid);
    verifier_egal(null, $id);
    foreach (['denomination', 'numero_entreprise', 'siege_code_postal', 'email', 'iban', 'statut_tva', 'exercice_debut'] as $champ) {
        verifier_vrai(isset($e[$champ]), "Erreur attendue sur $champ");
    }
    verifier_egal($avant, (int) Database::valeur('SELECT COUNT(*) FROM asbl'));
});

test('fiche : numéro d\'entreprise déjà enregistré refusé', function () {
    $uid = connecter_comme('nouveau@kipilo.test');
    [$id, $e] = Asbls::creer(fiche_valide(['numero_entreprise' => '0123456749']), $uid);
    verifier_egal(null, $id);
    verifier_egal(t('asbl.erreur.bce_existe'), $e['numero_entreprise']);
});

test('fiche : modification enregistrée et journalisée (anciennes et nouvelles valeurs)', function () {
    connecter_comme('admin@kipilo.test');
    $id = asbl_id('Les Amis du Parc');
    $a = Depot::parId($id);
    $in = $a;
    $in['siege_localite'] = 'Seraing';
    $in['statut_tva'] = 'franchise';
    verifier_egal([], Asbls::modifier($id, $in));
    verifier_egal('Seraing', Depot::parId($id)['siege_localite']);
    $details = json_decode((string) Database::valeur(
        "SELECT details FROM journal_audit WHERE action = 'asbl.modification' AND asbl_id = ? ORDER BY id DESC LIMIT 1", [$id]), true);
    verifier_egal(['avant' => 'Liège', 'apres' => 'Seraing'], $details['siege_localite']);
    verifier_egal(['siege_localite', 'statut_tva'], array_keys($details));
});

test('fiche : seul l\'administrateur peut modifier', function () {
    connecter_comme('tresorier@kipilo.test');
    Droits::choisirAsbl(asbl_id('Les Amis du Parc'));
    verifier_vrai(Droits::peut('asbl.voir'));
    verifier_faux(Droits::peut('asbl.modifier'));
    verifier_faux(Droits::peut('utilisateurs.gerer'));
});

test('offre : module payant inactif après la fin de l\'essai', function () {
    $id = asbl_id('Club Photo Namur');
    verifier_faux(Modules::actif($id, 'compta'));
    verifier_vrai(Modules::actif(asbl_id('Les Amis du Parc'), 'compta'));
    $etat = Modules::etat($id);
    verifier_egal('essai', $etat['compta']['statut']);
    verifier_faux($etat['compta']['actif']);
});

// ---- Équipe ------------------------------------------------------------------------------

test('équipe : invitation par e-mail puis acceptation par le bon compte', function () {
    $admin = utilisateur('admin@kipilo.test');
    $asblId = asbl_id('Les Amis du Parc');
    verifier_egal(null, Equipe::inviter($asblId, 'Noe.Invite@Kipilo.test', 'tresorier', $admin));
    verifier_egal('noe.invite@kipilo.test', Mailer::$dernier['a']);
    verifier_contient('Les Amis du Parc', Mailer::$dernier['texte']);
    $jeton = jeton_du_mail(Mailer::$dernier['texte']);
    verifier_egal(0, (int) Database::valeur('SELECT COUNT(*) FROM invitations WHERE jeton_hash = ?', [$jeton]), 'Jeton stocké haché');

    // Un autre compte ne peut pas l'accepter.
    verifier_egal('invitation.autre_adresse', Equipe::accepter(Equipe::invitationParJeton($jeton), utilisateur('lecteur@kipilo.test')));

    // Le bon compte (créé avec cette adresse) l'accepte.
    $uid = Database::inserer(
        'INSERT INTO utilisateurs (email, mot_de_passe_hash, prenom, nom, email_confirme_le, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
        ['noe.invite@kipilo.test', password_hash(MDP_TEST, PASSWORD_DEFAULT), 'Noé', 'Invité', maintenant(), maintenant(), maintenant()]
    );
    verifier_egal(null, Equipe::accepter(Equipe::invitationParJeton($jeton), utilisateur('noe.invite@kipilo.test')));
    verifier_egal('tresorier', Depot::roleDe($asblId, $uid));
    verifier_egal(null, Equipe::invitationParJeton($jeton), 'Invitation utilisée');
});

test('équipe : invitation refusée si déjà membre, e-mail ou rôle invalide', function () {
    $admin = utilisateur('admin@kipilo.test');
    $asblId = asbl_id('Les Amis du Parc');
    verifier_egal('equipe.erreur.deja_membre', Equipe::inviter($asblId, 'TRESORIER@kipilo.test', 'lecteur', $admin));
    verifier_egal('champ.email_invalide', Equipe::inviter($asblId, 'pas un email', 'lecteur', $admin));
    verifier_egal('equipe.erreur.role', Equipe::inviter($asblId, 'x@kipilo.test', 'patron', $admin));
});

test('équipe : une nouvelle invitation remplace l\'ancienne ; invitation expirée refusée', function () {
    $admin = utilisateur('admin@kipilo.test');
    $asblId = asbl_id('Les Amis du Parc');
    Equipe::inviter($asblId, 'double@kipilo.test', 'lecteur', $admin);
    $ancien = jeton_du_mail(Mailer::$dernier['texte']);
    Equipe::inviter($asblId, 'double@kipilo.test', 'secretaire', $admin);
    $nouveau = jeton_du_mail(Mailer::$dernier['texte']);
    verifier_egal(null, Equipe::invitationParJeton($ancien));
    verifier_egal('secretaire', Equipe::invitationParJeton($nouveau)['role']);
    Database::requete('UPDATE invitations SET expire_le = ? WHERE jeton_hash = ?', ['2000-01-01 00:00:00', hash('sha256', $nouveau)]);
    verifier_egal(null, Equipe::invitationParJeton($nouveau));
});

test('équipe : invitation en attente visible et acceptable depuis l\'accueil', function () {
    $invitations = Depot::invitationsOuvertesPour('nouveau@kipilo.test');
    verifier_egal(1, count($invitations));
    verifier_egal('Club Photo Namur', $invitations[0]['denomination']);
    verifier_egal(null, Equipe::accepter(Depot::invitationOuverte((int) $invitations[0]['id']), utilisateur('nouveau@kipilo.test')));
    verifier_egal('secretaire', Depot::roleDe(asbl_id('Club Photo Namur'), (int) utilisateur('nouveau@kipilo.test')['id']));
});

test('équipe : annuler une invitation d\'une autre ASBL est impossible', function () {
    $admin = utilisateur('admin@kipilo.test');
    Equipe::inviter(asbl_id('Les Amis du Parc'), 'annule@kipilo.test', 'lecteur', $admin);
    $inv = Depot::invitationsOuvertesPour('annule@kipilo.test')[0];
    verifier_faux(Equipe::annulerInvitation(asbl_id('Club Photo Namur'), (int) $inv['id']));
    verifier_vrai(Equipe::annulerInvitation(asbl_id('Les Amis du Parc'), (int) $inv['id']));
    verifier_egal([], Depot::invitationsOuvertesPour('annule@kipilo.test'));
});

test('équipe : changer un rôle, mais jamais retirer le dernier administrateur', function () {
    $asblId = asbl_id('Les Amis du Parc');
    $admin = (int) utilisateur('admin@kipilo.test')['id'];
    $lecteur = (int) utilisateur('lecteur@kipilo.test')['id'];
    verifier_egal('equipe.erreur.dernier_admin', Equipe::changerRole($asblId, $admin, 'lecteur'));
    verifier_egal('equipe.erreur.dernier_admin', Equipe::retirer($asblId, $admin));
    verifier_egal(null, Equipe::changerRole($asblId, $lecteur, 'admin'));
    verifier_egal(null, Equipe::changerRole($asblId, $admin, 'tresorier'), 'Possible : il reste un autre admin');
    verifier_egal(null, Equipe::changerRole($asblId, $admin, 'admin'));
    verifier_egal(null, Equipe::changerRole($asblId, $lecteur, 'lecteur'));
    verifier_egal('equipe.erreur.role', Equipe::changerRole($asblId, $lecteur, 'chef'));
    verifier_egal('erreur.introuvable', Equipe::changerRole($asblId, 999999, 'lecteur'));
});

test('équipe : retirer quelqu\'un lui retire l\'accès à l\'ASBL', function () {
    $asblId = asbl_id('Les Amis du Parc');
    $uid = (int) utilisateur('suspendu@kipilo.test')['id'];
    verifier_egal(null, Equipe::retirer($asblId, $uid));
    verifier_egal(null, Depot::roleDe($asblId, $uid));
    verifier_egal('erreur.introuvable', Equipe::retirer($asblId, $uid));
});

test('textes : toutes les clés d\'erreur renvoyées par Equipe existent', function () {
    $textes = require KIPILO_RACINE . '/app/lang/fr.php';
    preg_match_all("/return '([a-z_.]+)'/", (string) file_get_contents(KIPILO_RACINE . '/modules/asbl/Equipe.php'), $m);
    foreach (array_unique($m[1]) as $cle) {
        verifier_vrai(isset($textes[$cle]), "Texte manquant : $cle");
    }
});
