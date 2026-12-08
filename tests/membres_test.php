<?php
declare(strict_types=1);

use Kipilo\Core\Csv;
use Kipilo\Core\Database;
use Kipilo\Core\Droits;
use Kipilo\Core\Montant;
use Kipilo\Core\Validation;
use Kipilo\Module\Asbl\Exercices;
use Kipilo\Module\Membres\Cotisations;
use Kipilo\Module\Membres\Depot;
use Kipilo\Module\Membres\Membres;

function categorie_id(int $asblId, bool $effectif): int
{
    foreach (Depot::categories($asblId) as $c) {
        if ((int) $c['membre_effectif'] === ($effectif ? 1 : 0)) {
            return (int) $c['id'];
        }
    }
    throw new RuntimeException('Catégorie absente');
}

function nouveau_membre(int $asblId, array $surcharge = []): int
{
    [$id, $e] = Membres::creer($asblId, $surcharge + [
        'type' => 'physique', 'nom' => 'Test', 'prenom' => 'Membre', 'rue' => 'Rue 1', 'code_postal' => '4000',
        'localite' => 'Liège', 'pays' => 'BE', 'categorie_id' => categorie_id($asblId, true), 'date_admission' => '2024-01-15',
    ]);
    if ($id === null) {
        throw new RuntimeException('Création impossible : ' . json_encode($e, JSON_UNESCAPED_UNICODE));
    }
    return $id;
}

// ---- Outils communs ------------------------------------------------------------------------

test('montants : lecture des saisies belges, calcul en centimes, affichage', function () {
    verifier_egal('12.50', Montant::lire('12,5'));
    verifier_egal('1234.56', Montant::lire('1.234,56'));
    verifier_egal('1234.56', Montant::lire('1 234.56 €'));
    verifier_egal('1234.00', Montant::lire('1.234'));
    verifier_egal('25.00', Montant::lire('25'));
    verifier_egal('0.05', Montant::lire(',05'));
    verifier_egal(null, Montant::lire('-3'), 'Négatif refusé par défaut');
    verifier_egal('-3.00', Montant::lire('-3', true));
    verifier_egal(null, Montant::lire('douze'));
    verifier_egal(null, Montant::lire('1,234,567,8'));
    verifier_egal(1050, Montant::centimes('10.50'));
    verifier_egal('0.30', Montant::depuisCentimes(Montant::centimes('0.10') + Montant::centimes('0.20')), 'Pas d\'erreur d\'arrondi');
    verifier_egal("1.234,50\u{00A0}€", Montant::afficher('1234.5'));
    verifier_egal('25,00', Montant::pourSaisie('25.00'));
});

test('dates : formats acceptés', function () {
    verifier_egal('2026-06-01', Validation::date('2026-06-01'));
    verifier_egal('2026-06-01', Validation::date('01/06/2026'));
    verifier_egal('2026-06-01', Validation::date('1.6.2026'));
    verifier_egal(null, Validation::date('31/04/2026'));
    verifier_egal(null, Validation::date('demain'));
});

test('CSV : BOM, point-virgule, formules neutralisées', function () {
    $csv = Csv::contenu(['Nom', 'Montant'], [['=SOMME(A1)', '12,50'], ['-5', '@x']]);
    verifier_vrai(str_starts_with($csv, "\xEF\xBB\xBF"));
    verifier_contient('Nom;Montant', $csv);
    verifier_contient("'=SOMME(A1)", $csv);
    verifier_contient("-5;'@x", $csv, 'Un nombre négatif reste un nombre');
});

// ---- Membres -------------------------------------------------------------------------------

test('membres : création d\'une ASBL -> catégories par défaut (effectif + adhérent)', function () {
    $uid = connecter_comme('nouveau@kipilo.test');
    [$id] = \Kipilo\Module\Asbl\Asbls::creer(fiche_valide(['denomination' => 'ASBL Catégories']), $uid);
    $cats = Depot::categories($id);
    verifier_egal(['Membre effectif', 'Membre adhérent'], array_column($cats, 'libelle'));
    verifier_egal([1, 0], array_map('intval', array_column($cats, 'membre_effectif')));
});

test('membres : ajout d\'une personne -> admission inscrite au registre aujourd\'hui', function () {
    $asbl = asbl_id('Club Photo Namur');
    $id = nouveau_membre($asbl, ['nom' => 'Lejeune', 'prenom' => 'Paul', 'email' => 'Paul@Exemple.TEST']);
    $m = Depot::membre($asbl, $id);
    verifier_egal('Lejeune', $m['nom']);
    verifier_egal('paul@exemple.test', $m['email']);
    verifier_egal(date('Y-m-d'), $m['admission_inscrite_le']);
    verifier_egal(1, (int) Database::valeur("SELECT COUNT(*) FROM journal_audit WHERE action = 'membres.admission' AND cible_id = ?", [$id]));
});

test('membres : personne morale -> dénomination et forme légale', function () {
    $asbl = asbl_id('Club Photo Namur');
    $id = nouveau_membre($asbl, ['type' => 'morale', 'nom' => 'ignoré', 'prenom' => 'ignoré',
        'denomination' => 'Photo Club Liège', 'forme_legale' => 'ASBL']);
    $m = Depot::membre($asbl, $id);
    verifier_egal(null, $m['nom'], 'Champs de personne physique vidés');
    verifier_egal('Photo Club Liège (ASBL)', nom_personne($m));
});

test('membres : champs invalides refusés', function () {
    [$id, $e] = Membres::creer(asbl_id('Club Photo Namur'), [
        'type' => 'physique', 'nom' => '', 'prenom' => '', 'email' => 'x', 'code_postal' => '123', 'pays' => 'BE',
        'categorie_id' => 999999, 'date_admission' => date('Y-m-d', strtotime('+10 days')), 'date_naissance' => '2099-01-01',
    ]);
    verifier_egal(null, $id);
    foreach (['nom', 'prenom', 'email', 'code_postal', 'categorie_id', 'date_admission', 'date_naissance'] as $c) {
        verifier_vrai(isset($e[$c]), "Erreur attendue : $c");
    }
});

test('membres : catégorie d\'une autre ASBL refusée (séparation des données)', function () {
    [$id, $e] = Membres::creer(asbl_id('Club Photo Namur'), [
        'type' => 'physique', 'nom' => 'A', 'prenom' => 'B', 'pays' => 'BE',
        'categorie_id' => categorie_id(asbl_id('Les Amis du Parc'), true), 'date_admission' => '2024-01-01',
    ]);
    verifier_egal(null, $id);
    verifier_vrai(isset($e['categorie_id']));
});

test('membres : un membre d\'une autre ASBL est invisible', function () {
    $idParc = (int) Database::valeur('SELECT id FROM membres WHERE asbl_id = ? LIMIT 1', [asbl_id('Les Amis du Parc')]);
    verifier_egal(null, Depot::membre(asbl_id('Club Photo Namur'), $idParc));
    verifier_egal(['general' => t('erreur.introuvable')], Membres::modifier(asbl_id('Club Photo Namur'), $idParc, ['nom' => 'Pirate']));
    verifier_egal('erreur.introuvable', Membres::sortie(asbl_id('Club Photo Namur'), $idParc, '2025-01-01', 'exclusion'));
});

test('membres : modification journalisée avec anciennes et nouvelles valeurs', function () {
    $asbl = asbl_id('Club Photo Namur');
    $id = nouveau_membre($asbl, ['nom' => 'Avant']);
    $m = Depot::membre($asbl, $id);
    verifier_egal([], Membres::modifier($asbl, $id, ['nom' => 'Après', 'localite' => 'Namur'] + $m));
    $d = json_decode((string) Database::valeur("SELECT details FROM journal_audit WHERE action = 'membres.modification' AND cible_id = ? ORDER BY id DESC", [$id]), true);
    verifier_egal(['avant' => 'Avant', 'apres' => 'Après'], $d['nom']);
    verifier_egal(['nom', 'localite'], array_keys($d));
});

test('membres : sortie, annulation, nouvelle adhésion', function () {
    $asbl = asbl_id('Club Photo Namur');
    $id = nouveau_membre($asbl, ['nom' => 'Sortant', 'date_admission' => '2023-02-01']);
    verifier_egal('membres.erreur.date_sortie', Membres::sortie($asbl, $id, '2023-01-01', 'demission'), 'Sortie avant admission');
    verifier_egal('membres.erreur.motif', Membres::sortie($asbl, $id, '2025-01-01', 'fâché'));
    verifier_egal(null, Membres::sortie($asbl, $id, '2025-01-01', 'demission'));
    verifier_egal('membres.erreur.deja_sorti', Membres::sortie($asbl, $id, '2025-02-01', 'exclusion'));
    $m = Depot::membre($asbl, $id);
    verifier_egal(['2025-01-01', 'demission', date('Y-m-d')], [$m['date_sortie'], $m['motif_sortie'], $m['sortie_inscrite_le']]);

    verifier_vrai(Membres::annulerSortie($asbl, $id));
    verifier_egal(null, Depot::membre($asbl, $id)['date_sortie']);
    Membres::sortie($asbl, $id, '2025-01-01', 'demission');

    [, $err] = Membres::readhesion($asbl, $id, ['categorie_id' => categorie_id($asbl, false), 'date_admission' => '2024-12-01']);
    verifier_egal('membres.erreur.readhesion_date', $err);
    [$nouvel, $err] = Membres::readhesion($asbl, $id, ['categorie_id' => categorie_id($asbl, false), 'date_admission' => '2025-06-01']);
    verifier_egal(null, $err);
    verifier_egal(2, count(Depot::adhesionsDe($asbl, (int) $m['personne_id'])), 'Historique conservé : 2 adhésions');
    [, $err] = Membres::readhesion($asbl, $id, ['categorie_id' => categorie_id($asbl, false), 'date_admission' => '2025-07-01']);
    verifier_egal('membres.erreur.deja_membre', $err);
    verifier_faux(Membres::annulerSortie($asbl, $id), 'Annulation impossible : nouvelle adhésion en cours');
});

test('registre : seulement les membres effectifs, à une date donnée ou historique complet', function () {
    $parc = asbl_id('Les Amis du Parc');
    $aujourdhui = array_map('nom_personne', Depot::registre($parc, date('Y-m-d')));
    verifier_vrai(in_array('Dupont Marie', $aujourdhui, true));
    verifier_vrai(in_array('Comité de quartier Saint-Gilles (ASBL)', $aujourdhui, true), 'Personne morale incluse');
    verifier_faux(in_array('Renard Claire', $aujourdhui, true), 'Adhérente exclue du registre');
    verifier_faux(in_array('Peeters Luc', $aujourdhui, true), 'Sorti en 2025');

    $en2024 = array_map('nom_personne', Depot::registre($parc, '2024-06-01'));
    verifier_vrai(in_array('Peeters Luc', $en2024, true), 'Encore membre en 2024');
    verifier_vrai(in_array('Comité de quartier Saint-Gilles (ASBL)', $en2024, true), 'Admis en 2023');
    verifier_faux(in_array('Mertens Anne', Depot::registre($parc, '2021-12-31') ? array_map('nom_personne', Depot::registre($parc, '2021-12-31')) : [], true), 'Pas encore admise fin 2021');

    $historique = array_map('nom_personne', Depot::registre($parc, null));
    verifier_vrai(in_array('Peeters Luc', $historique, true));
});

test('registre : la liste des membres actuels exclut les anciens, la recherche fonctionne', function () {
    $parc = asbl_id('Les Amis du Parc');
    $noms = array_map('nom_personne', Depot::liste($parc, 'actifs', null, '', null, date('Y-m-d')));
    verifier_faux(in_array('Peeters Luc', $noms, true));
    verifier_egal(['Peeters Luc'], array_map('nom_personne', Depot::liste($parc, 'anciens', null, '', null, date('Y-m-d'))));
    verifier_egal(['Dupont Marie'], array_map('nom_personne', Depot::liste($parc, 'tous', null, 'marie dup', null, date('Y-m-d'))));
    verifier_egal([], Depot::liste($parc, 'tous', null, '%', null, date('Y-m-d')), 'Le % est cherché comme un caractère');
});

test('catégories : création, nom unique, désactivation', function () {
    $asbl = asbl_id('Club Photo Namur');
    verifier_egal(null, Membres::enregistrerCategorie($asbl, null, 'Membre d\'honneur', false));
    verifier_egal('membres.erreur.categorie_existe', Membres::enregistrerCategorie($asbl, null, 'Membre d\'honneur', true));
    verifier_egal('champ.obligatoire', Membres::enregistrerCategorie($asbl, null, '  ', true));
    $id = (int) Database::valeur("SELECT id FROM categories_membre WHERE asbl_id = ? AND libelle = 'Membre d''honneur'", [$asbl]);
    verifier_egal(null, Membres::enregistrerCategorie($asbl, $id, 'Membre d\'honneur', false, false));
    [$m, $e] = Membres::creer($asbl, ['type' => 'physique', 'nom' => 'X', 'prenom' => 'Y', 'pays' => 'BE', 'categorie_id' => $id, 'date_admission' => '2024-01-01']);
    verifier_vrai(isset($e['categorie_id']), 'Catégorie désactivée refusée pour un nouveau membre');
});

test('droits : le trésorier voit les membres sans pouvoir les modifier ; le secrétaire ne gère pas les cotisations', function () {
    connecter_comme('tresorier@kipilo.test');
    Droits::choisirAsbl(asbl_id('Les Amis du Parc'));
    verifier_vrai(Droits::peut('membres.voir'));
    verifier_faux(Droits::peut('membres.modifier'));
    verifier_vrai(Droits::peut('cotisations.modifier'));
    connecter_comme('secretaire@kipilo.test');
    Droits::choisirAsbl(asbl_id('Les Amis du Parc'));
    verifier_vrai(Droits::peut('membres.modifier'));
    verifier_faux(Droits::peut('cotisations.modifier'));
});

// ---- Cotisations ---------------------------------------------------------------------------

test('cotisations : statut selon dû et payé', function () {
    verifier_egal('paye', Cotisations::statut('25.00', '25.00'));
    verifier_egal('paye', Cotisations::statut('25.00', '30.00'));
    verifier_egal('partiel', Cotisations::statut('25.00', '10.00'));
    verifier_egal('impaye', Cotisations::statut('25.00', '0.00'));
    verifier_egal('exempte', Cotisations::statut('0.00', '0.00'));
});

test('cotisations : tarifs, génération sans doublon, membres sans tarif signalés', function () {
    $asbl = asbl_id('Club Photo Namur');
    $ex = Exercices::courant($asbl);
    $effectif = categorie_id($asbl, true);
    $adherent = categorie_id($asbl, false);
    nouveau_membre($asbl, ['nom' => 'Cotisant', 'date_admission' => '2024-01-01']);
    nouveau_membre($asbl, ['nom' => 'Adhérent', 'categorie_id' => $adherent]);

    verifier_egal([$effectif => t('montant.invalide')], Cotisations::definirTarifs($asbl, (int) $ex['id'], [$effectif => 'abc']));
    verifier_egal([], Cotisations::definirTarifs($asbl, (int) $ex['id'], [$effectif => '30', $adherent => '']));
    verifier_egal([$effectif => '30.00'], Depot::tarifs($asbl, (int) $ex['id']));

    $r = Cotisations::generer($asbl, (int) $ex['id']);
    verifier_vrai($r['creees'] >= 1);
    verifier_vrai($r['sans_tarif'] >= 1, 'Les adhérents n\'ont pas de tarif');
    verifier_egal(['creees' => 0, 'sans_tarif' => $r['sans_tarif']], Cotisations::generer($asbl, (int) $ex['id']), 'Deuxième passage : rien de nouveau');
    foreach (Depot::cotisationsExercice($asbl, (int) $ex['id']) as $c) {
        verifier_egal('30.00', $c['montant_du']);
    }
});

test('cotisations : un ancien membre sorti avant l\'exercice n\'en reçoit pas', function () {
    $parc = asbl_id('Les Amis du Parc');
    $ex = Exercices::courant($parc);
    $peeters = (int) Database::valeur("SELECT m.id FROM membres m JOIN personnes p ON p.id = m.personne_id WHERE p.nom = 'Peeters'");
    $avait = array_filter(Depot::cotisationsExercice($parc, (int) $ex['id']), static fn ($c) => (int) $c['membre_id'] === $peeters);
    $sortie = Depot::membre($parc, $peeters)['date_sortie'];
    verifier_egal($sortie >= $ex['date_debut'] ? 1 : 0, count($avait));
});

test('cotisations : paiement enregistré, validations, journal', function () {
    $parc = asbl_id('Les Amis du Parc');
    $ex = Exercices::courant($parc);
    $c = array_values(array_filter(Depot::cotisationsExercice($parc, (int) $ex['id']),
        static fn ($c) => Cotisations::statut($c['montant_du'], $c['montant_paye']) === 'impaye'))[0];

    $e = Cotisations::enregistrerPaiement($parc, (int) $c['id'], ['montant_du' => '25', 'montant_paye' => '10', 'date_paiement' => '', 'mode_paiement' => 'troc']);
    verifier_vrai(isset($e['date_paiement'], $e['mode_paiement']));

    verifier_egal([], Cotisations::enregistrerPaiement($parc, (int) $c['id'],
        ['montant_du' => '25,00', 'montant_paye' => '10,50', 'date_paiement' => date('d/m/Y'), 'mode_paiement' => 'especes']));
    $apres = Depot::cotisation($parc, (int) $c['id']);
    verifier_egal(['10.50', 'especes', 'partiel'], [$apres['montant_paye'], $apres['mode_paiement'], Cotisations::statut($apres['montant_du'], $apres['montant_paye'])]);

    verifier_egal([], Cotisations::enregistrerPaiement($parc, (int) $c['id'], ['montant_du' => '0', 'montant_paye' => '']));
    $exempte = Depot::cotisation($parc, (int) $c['id']);
    verifier_egal('exempte', Cotisations::statut($exempte['montant_du'], $exempte['montant_paye']));
    verifier_vrai((int) Database::valeur("SELECT COUNT(*) FROM journal_audit WHERE action = 'cotisations.paiement' AND cible_id = ?", [$c['id']]) >= 2);
});

test('cotisations : totaux exacts au centime', function () {
    $t = Cotisations::totaux([
        ['montant_du' => '25.00', 'montant_paye' => '25.00'],
        ['montant_du' => '10.10', 'montant_paye' => '0.20'],
        ['montant_du' => '0.00', 'montant_paye' => '0.00'],
    ]);
    verifier_egal(['35.10', '25.20', '9.90'], [$t['du'], $t['paye'], $t['reste']]);
    verifier_egal(['paye' => 1, 'partiel' => 1, 'impaye' => 0, 'exempte' => 1], $t['nb']);
});

test('cotisations : ajout manuel pour un membre, pas deux fois le même exercice', function () {
    $asbl = asbl_id('Club Photo Namur');
    $id = nouveau_membre($asbl, ['nom' => 'Manuel']);
    $ex = Exercices::courant($asbl);
    verifier_egal('montant.invalide', Cotisations::ajouterPourMembre($asbl, $id, (int) $ex['id'], 'x'));
    verifier_egal(null, Cotisations::ajouterPourMembre($asbl, $id, (int) $ex['id'], '15'));
    verifier_egal('cotisations.erreur.existe', Cotisations::ajouterPourMembre($asbl, $id, (int) $ex['id'], '15'));
    $exAutre = Exercices::courant(asbl_id('Les Amis du Parc'));
    verifier_egal('erreur.introuvable', Cotisations::ajouterPourMembre($asbl, $id, (int) $exAutre['id'], '15'), 'Exercice d\'une autre ASBL refusé');
});
