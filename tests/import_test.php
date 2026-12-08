<?php
declare(strict_types=1);

use Kipilo\Core\Csv;
use Kipilo\Core\Database;
use Kipilo\Module\Compta\Depot as ComptaDepot;
use Kipilo\Module\Import\Depot;
use Kipilo\Module\Import\Imports;
use Kipilo\Module\Membres\Depot as MembresDepot;

function fixture(string $nom): string
{
    return (string) file_get_contents(__DIR__ . '/fixtures/' . $nom);
}

function nb_lignes(int $importId, string $statut): int
{
    return (int) Database::valeur('SELECT COUNT(*) FROM import_lignes WHERE import_id = ? AND statut = ?', [$importId, $statut]);
}

// ---- Lecture CSV ---------------------------------------------------------------------------

test('csv : séparateur, encodage Windows-1252, lignes vides, BOM', function () {
    $m = Csv::lire(fixture('membres_utf8.csv'));
    verifier_egal(';', $m['separateur']);
    verifier_egal('UTF-8', $m['encodage']);
    verifier_egal('Prénom', $m['entetes'][1]);
    verifier_egal(6, count($m['lignes']), 'Ligne vide ignorée');

    $b = Csv::lire(fixture('banque_cp1252.csv'));
    verifier_egal(',', $b['separateur']);
    verifier_egal('Windows-1252', $b['encodage']);
    verifier_egal('Référence', $b['entetes'][4], 'Accents convertis en UTF-8');
    verifier_egal('-45,90', $b['lignes'][0][1], 'Guillemets gérés');

    $bom = Csv::lire("\xEF\xBB\xBFa;b;a\n1;2\n");
    verifier_egal(['a', 'b', 'a (3)'], $bom['entetes'], 'En-têtes en double renommés');
    verifier_egal([['1', '2', '']], $bom['lignes'], 'Ligne complétée');
});

test('import : dates de fichiers', function () {
    verifier_egal('2026-03-05', Imports::lireDate('05/03/2026'));
    verifier_egal('2026-03-05', Imports::lireDate('5.3.26'));
    verifier_egal('1998-03-05', Imports::lireDate('05/03/98'));
    verifier_egal('2026-03-05', Imports::lireDate('2026-03-05 14:22:00'));
    verifier_egal(null, Imports::lireDate('32/01/2026'));
});

test('import : correspondance des colonnes devinée d\'après les en-têtes', function () {
    $m = Csv::lire(fixture('membres_utf8.csv'));
    $devine = Imports::devinerCorrespondances('membres', $m['entetes']);
    ksort($devine);
    verifier_egal(
        ['categorie' => 7, 'code_postal' => 3, 'date_admission' => 6, 'email' => 5, 'localite' => 4, 'nom' => 0, 'prenom' => 1, 'rue' => 2],
        $devine
    );
    $b = Csv::lire(fixture('banque_cp1252.csv'));
    $g = Imports::devinerCorrespondances('operations', $b['entetes']);
    verifier_egal([0, 1, 2, 3, 4], [$g['date'], $g['montant'], $g['tiers'], $g['libelle'], $g['reference_banque']]);
});

// ---- Import de membres -----------------------------------------------------------------------

test('import membres : aperçu sans rien écrire, doublons et erreurs détectés', function () {
    $parc = asbl_id('Les Amis du Parc');
    $avant = (int) Database::valeur('SELECT COUNT(*) FROM membres WHERE asbl_id = ?', [$parc]);
    [$id, $err] = Imports::creer($parc, 'membres', 'membres.csv', fixture('membres_utf8.csv'), null);
    verifier_egal(null, $err);
    $import = Depot::import($parc, $id);
    $r = Imports::analyser($parc, $id, ['colonnes' => Imports::devinerCorrespondances('membres', $import['entetes']), 'options' => []]);

    verifier_egal(['nouveau' => 2, 'doublon' => 2, 'erreur' => 2], $r);
    verifier_egal($avant, (int) Database::valeur('SELECT COUNT(*) FROM membres WHERE asbl_id = ?', [$parc]), "L'aperçu ne crée rien");

    $lignes = array_column(Depot::lignes($id), null, 'numero_ligne');
    verifier_egal('nouveau', $lignes[2]['statut'], 'Durand Élodie');
    verifier_egal('doublon', $lignes[3]['statut'], 'Dupont Marie existe (e-mail en majuscules)');
    verifier_egal('nouveau', $lignes[4]['statut'], 'Lefèvre Paul, date ISO');
    verifier_egal('erreur', $lignes[5]['statut'], 'Nom manquant');
    verifier_egal('doublon', $lignes[6]['statut'], 'Durand Élodie en double dans le fichier');
    verifier_egal('erreur', $lignes[7]['statut'], 'Catégorie inconnue sans catégorie par défaut');
    verifier_contient("Membre d'honneur", (string) $lignes[7]['message']);
});

test('import membres : catégorie par défaut, validation, fichier déjà importé refusé', function () {
    $parc = asbl_id('Les Amis du Parc');
    $adherent = (int) Database::valeur('SELECT id FROM categories_membre WHERE asbl_id = ? AND membre_effectif = 0', [$parc]);
    $import = Database::ligne("SELECT id FROM imports WHERE asbl_id = ? AND type = 'membres' AND statut = 'apercu' ORDER BY id DESC", [$parc]);
    $id = (int) $import['id'];
    $entetes = Depot::import($parc, $id)['entetes'];
    $r = Imports::analyser($parc, $id, ['colonnes' => Imports::devinerCorrespondances('membres', $entetes), 'options' => ['categorie_id' => $adherent]]);
    verifier_egal(['nouveau' => 3, 'doublon' => 2, 'erreur' => 1], $r, 'Martin Luc passe avec la catégorie par défaut');

    [$res, $err] = Imports::valider($parc, $id, null);
    verifier_egal(null, $err);
    verifier_egal(3, $res['nouveau']);
    $noms = array_map('nom_personne', MembresDepot::liste($parc, 'tous', null, '', null, date('Y-m-d')));
    verifier_vrai(in_array('Durand Élodie', $noms, true));
    verifier_vrai(in_array('Martin Luc', $noms, true));
    $luc = Database::ligne("SELECT m.*, c.libelle FROM membres m JOIN personnes p ON p.id = m.personne_id JOIN categories_membre c ON c.id = m.categorie_id WHERE p.email = 'luc.martin@exemple.test'");
    verifier_egal(['2024-10-10', 'Membre adhérent'], [$luc['date_admission'], $luc['libelle']]);

    verifier_egal('valide', Depot::import($parc, $id)['statut']);
    verifier_egal('[]', Database::valeur('SELECT brut FROM import_lignes WHERE import_id = ? LIMIT 1', [$id]), 'Données brutes effacées après import (RGPD)');
    [, $err] = Imports::valider($parc, $id, null);
    verifier_vrai($err !== null, 'Pas de double validation');

    [$id2, $err] = Imports::creer($parc, 'membres', 'membres-bis.csv', fixture('membres_utf8.csv'), null);
    verifier_egal(null, $id2);
    verifier_contient('déjà été importé', (string) $err);
});

test('import membres : réimport d\'un autre fichier -> les personnes importées sont des doublons', function () {
    $parc = asbl_id('Les Amis du Parc');
    $contenu = "Nom;Prénom;Date d'adhésion\nDurand;Elodie;01/01/2024\nNOUVEAU;Nestor;01/01/2024\n";
    [$id] = Imports::creer($parc, 'membres', 'autre.csv', $contenu, null);
    $effectif = (int) Database::valeur('SELECT id FROM categories_membre WHERE asbl_id = ? AND membre_effectif = 1', [$parc]);
    $r = Imports::analyser($parc, $id, ['colonnes' => ['nom' => 0, 'prenom' => 1, 'date_admission' => 2], 'options' => ['categorie_id' => $effectif]]);
    verifier_egal(['nouveau' => 1, 'doublon' => 1, 'erreur' => 0], $r, 'Élodie = Elodie (accents ignorés)');
    verifier_vrai(Imports::annuler($parc, $id));
    verifier_egal('annule', Depot::import($parc, $id)['statut']);
    verifier_faux(Imports::annuler($parc, $id));
});

// ---- Import d'opérations -------------------------------------------------------------------

test('import opérations : montant signé, doublons, erreurs, validation', function () {
    $a = asbl_compta('Import Banque', '2026-03-15');
    [$id, $err] = Imports::creer($a['id'], 'operations', 'banque.csv', fixture('banque_cp1252.csv'), null);
    verifier_egal(null, $err);
    $entetes = Depot::import($a['id'], $id)['entetes'];
    $colonnes = Imports::devinerCorrespondances('operations', $entetes);

    $r = Imports::analyser($a['id'], $id, ['colonnes' => $colonnes, 'options' => ['compte_id' => $a['banque']]]);
    verifier_egal(['nouveau' => 0, 'doublon' => 0, 'erreur' => 5], $r, 'Sans catégorie par défaut, tout est en erreur');

    $r = Imports::analyser($a['id'], $id, ['colonnes' => $colonnes, 'options' => [
        'compte_id' => $a['banque'], 'categorie_recette' => $a['recette'], 'categorie_depense' => $a['depense'],
    ]]);
    verifier_egal(['nouveau' => 2, 'doublon' => 1, 'erreur' => 2], $r, 'REF-002 en double ; montant nul ; date fausse');

    verifier_egal(0, count(ComptaDepot::journal($a['id'], (int) Database::valeur("SELECT id FROM exercices WHERE asbl_id = ? AND libelle = '2026'", [$a['id']]))));
    [$res] = Imports::valider($a['id'], $id, null);
    verifier_egal(2, $res['nouveau']);
    $ops = ComptaDepot::journal($a['id'], (int) Database::valeur("SELECT id FROM exercices WHERE asbl_id = ? AND libelle = '2026'", [$a['id']]));
    verifier_egal([['depense', '45.90', 'Brico'], ['recette', '250.00', 'Commune']], array_map(static fn ($o) => [$o['sens'], $o['montant'], $o['tiers']], $ops));
    verifier_egal($id, (int) $ops[0]['import_id']);
});

test('import opérations : colonnes crédit/débit, catégorie par nom ou par code, compte obligatoire', function () {
    $a = asbl_compta('Import Colonnes', '2026-03-15');
    [$id] = Imports::creer($a['id'], 'operations', 'colonnes.csv', fixture('banque_colonnes.csv'), null);
    $entetes = Depot::import($a['id'], $id)['entetes'];
    $colonnes = Imports::devinerCorrespondances('operations', $entetes);
    verifier_egal([0, 1, 2, 3, 4], [$colonnes['date'], $colonnes['montant_recette'], $colonnes['montant_depense'], $colonnes['libelle'], $colonnes['categorie']]);

    $r = Imports::analyser($a['id'], $id, ['colonnes' => $colonnes, 'options' => []]);
    verifier_egal(3, $r['erreur'], 'Sans compte choisi, aucune ligne valable');

    $r = Imports::analyser($a['id'], $id, ['colonnes' => $colonnes, 'options' => ['compte_id' => $a['banque']]]);
    verifier_egal(['nouveau' => 2, 'doublon' => 0, 'erreur' => 1], $r);
    $lignes = Depot::lignes($id, 'nouveau');
    verifier_egal(['recette', 'depense'], array_column(array_column($lignes, 'donnees'), 'sens'));
    $frais = ComptaDepot::categorie($a['id'], (int) $lignes[1]['donnees']['categorie_id']);
    verifier_egal('65', $frais['code_mar'], 'Catégorie trouvée par son code');
});

test('import : séparation des ASBL et un import déjà validé n\'est pas réanalysable', function () {
    $parc = asbl_id('Les Amis du Parc');
    $id = (int) Database::valeur("SELECT id FROM imports WHERE asbl_id = ? AND statut = 'valide' LIMIT 1", [$parc]);
    verifier_egal(null, Depot::import(asbl_id('Club Photo Namur'), $id));
    verifier_exception(RuntimeException::class, fn () => Imports::analyser(asbl_id('Club Photo Namur'), $id, []));
    verifier_exception(RuntimeException::class, fn () => Imports::analyser($parc, $id, []));
});

test('import : fichiers refusés (vide, sans données, trop gros, type inconnu)', function () {
    $parc = asbl_id('Les Amis du Parc');
    verifier_vrai(Imports::creer($parc, 'membres', 'x.csv', '', null)[1] !== null);
    verifier_vrai(Imports::creer($parc, 'membres', 'x.csv', "Nom;Prénom\n", null)[1] !== null);
    verifier_vrai(Imports::creer($parc, 'membres', 'x.csv', str_repeat('a', Imports::TAILLE_MAX + 1), null)[1] !== null);
    verifier_vrai(Imports::creer($parc, 'factures', 'x.csv', "a;b\n1;2\n", null)[1] !== null);
});
