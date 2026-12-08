<?php
declare(strict_types=1);

use Kipilo\Core\AccesRefuse;
use Kipilo\Core\Database;
use Kipilo\Core\Droits;
use Kipilo\Core\Modules;
use Kipilo\Module\Asbl\Asbls;
use Kipilo\Module\Asbl\Exercices;
use Kipilo\Module\Compta\Compta;
use Kipilo\Module\Compta\Depot;

/** ASBL neuve avec un compte bancaire et une caisse ; exercice civil. */
function asbl_compta(string $nom, string $aujourdhui = '2026-03-15'): array
{
    $uid = (int) Database::valeur("SELECT id FROM utilisateurs WHERE email = 'nouveau@kipilo.test'");
    [$id, $e] = Asbls::creer(fiche_valide(['denomination' => $nom]), $uid, $aujourdhui);
    if ($id === null) {
        throw new RuntimeException(json_encode($e));
    }
    Compta::assurerParametres($id);
    Compta::enregistrerCompte($id, null, ['type' => 'banque', 'libelle' => 'Banque']);
    Compta::enregistrerCompte($id, null, ['type' => 'caisse', 'libelle' => 'Caisse']);
    return [
        'id'     => $id,
        'banque' => (int) Depot::compteParLibelle($id, 'Banque')['id'],
        'caisse' => (int) Depot::compteParLibelle($id, 'Caisse')['id'],
        'recette'=> (int) Depot::categorieParCode($id, 'recette', '730')['id'],
        'depense'=> (int) Depot::categorieParCode($id, 'depense', '61')['id'],
    ];
}

function operation(array $a, array $surcharge = []): array
{
    return Compta::creerOperation($a['id'], $surcharge + [
        'date_operation' => '2026-02-10', 'sens' => 'depense', 'compte_id' => $a['banque'],
        'montant' => '10,00', 'categorie_id' => $a['depense'], 'libelle' => 'Opération de test',
    ], null);
}

test('compta : catégories par défaut créées une seule fois', function () {
    $a = asbl_compta('Compta Défaut');
    $n = count(Depot::categories($a['id']));
    verifier_egal(count(Compta::CATEGORIES_DEFAUT), $n);
    Compta::assurerParametres($a['id']);
    verifier_egal($n, count(Depot::categories($a['id'])));
});

test('compta : comptes financiers (nom unique, IBAN vérifié)', function () {
    $a = asbl_compta('Compta Comptes');
    verifier_egal('compta.erreur.compte_existe', Compta::enregistrerCompte($a['id'], null, ['type' => 'banque', 'libelle' => 'Banque']));
    verifier_egal('asbl.erreur.iban', Compta::enregistrerCompte($a['id'], null, ['type' => 'banque', 'libelle' => 'Épargne', 'iban' => 'BE00']));
    verifier_egal('champ.obligatoire', Compta::enregistrerCompte($a['id'], null, ['type' => 'coffre', 'libelle' => 'X']));
    verifier_egal(null, Compta::enregistrerCompte($a['id'], null, ['type' => 'epargne', 'libelle' => 'Épargne', 'iban' => 'be68 5390 0754 7034']));
});

test('compta : numéros de pièce séquentiels par exercice', function () {
    $a = asbl_compta('Compta Numéros');
    [$id1] = operation($a);
    [$id2] = operation($a, ['libelle' => 'Deuxième']);
    [$id3] = operation($a, ['date_operation' => '2025-12-20', 'libelle' => 'Exercice précédent']);
    verifier_egal([1, 2, 1], [
        (int) Depot::operation($a['id'], $id1)['numero_piece'],
        (int) Depot::operation($a['id'], $id2)['numero_piece'],
        (int) Depot::operation($a['id'], $id3)['numero_piece'],
    ]);
    verifier_egal('2025', Depot::operation($a['id'], $id3)['exercice']);
});

test('compta : validations (montant, catégorie du bon sens, transfert, date)', function () {
    $a = asbl_compta('Compta Validations');
    [, $e] = operation($a, ['montant' => '0']);
    verifier_vrai(isset($e['montant']));
    [, $e] = operation($a, ['montant' => '-5']);
    verifier_vrai(isset($e['montant']), 'Montant négatif refusé : choisir recette ou dépense');
    [, $e] = operation($a, ['sens' => 'recette', 'categorie_id' => $a['depense']]);
    verifier_vrai(isset($e['categorie_id']), 'Catégorie de dépense sur une recette');
    [, $e] = operation($a, ['sens' => 'transfert', 'compte_destination_id' => $a['banque']]);
    verifier_vrai(isset($e['compte_destination_id']), 'Transfert vers le même compte');
    [, $e] = operation($a, ['date_operation' => '31/02/2026']);
    verifier_vrai(isset($e['date_operation']));
    [, $e] = operation($a, ['libelle' => ' ']);
    verifier_vrai(isset($e['libelle']));
    $autre = asbl_compta('Compta Autre');
    [, $e] = operation($a, ['compte_id' => $autre['banque']]);
    verifier_vrai(isset($e['compte_id']), 'Compte d\'une autre ASBL refusé');
    [, $e] = operation($a, ['categorie_id' => $autre['depense']]);
    verifier_vrai(isset($e['categorie_id']), 'Catégorie d\'une autre ASBL refusée');
});

test('compta : soldes avec ouverture, recettes, dépenses et transferts', function () {
    $a = asbl_compta('Compta Soldes');
    $ex = Exercices::courant($a['id'], '2026-03-15');
    verifier_egal(null, Compta::definirSoldeOuverture($a['id'], $a['banque'], (int) $ex['id'], '1.000,00'));
    verifier_egal(null, Compta::definirSoldeOuverture($a['id'], $a['caisse'], (int) $ex['id'], '50'));
    operation($a, ['sens' => 'recette', 'categorie_id' => $a['recette'], 'montant' => '250,10', 'compte_id' => $a['caisse']]);
    operation($a, ['montant' => '99,99']);
    operation($a, ['sens' => 'transfert', 'compte_id' => $a['caisse'], 'compte_destination_id' => $a['banque'], 'montant' => '200', 'date_operation' => '2026-02-11']);

    $s = Compta::soldes($a['id'], $ex);
    verifier_egal('1100.01', $s[$a['banque']]['solde'], '1000 − 99,99 + 200');
    verifier_egal('100.10', $s[$a['caisse']]['solde'], '50 + 250,10 − 200');
    $r = Compta::rapport($a['id'], $ex);
    verifier_egal(['250.10', '99.99', '150.11'], [$r['total_recettes'], $r['total_depenses'], $r['resultat']], 'Le transfert n\'est ni recette ni dépense');
    verifier_egal('1200.11', $r['total_cloture']);
    verifier_egal('1050.00', $r['total_ouverture']);

    $auDix = Compta::soldes($a['id'], $ex, '2026-02-10');
    verifier_egal('900.01', $auDix[$a['banque']]['solde'], 'Solde à une date : sans le transfert du 11');
});

test('compta : doublon probable signalé (même référence ou même opération)', function () {
    $a = asbl_compta('Compta Doublons');
    [, , $d] = operation($a, ['reference_banque' => 'EXT-001']);
    verifier_egal(null, $d);
    [, , $d] = operation($a, ['reference_banque' => 'EXT-001', 'libelle' => 'Autre libellé']);
    verifier_vrai($d !== null, 'Même référence bancaire');
    [, , $d] = operation($a, ['libelle' => '  opération   DE test ']);
    verifier_vrai($d !== null, 'Même compte, date, montant et libellé (normalisé)');
});

test('compta : modification et suppression journalisées', function () {
    $a = asbl_compta('Compta Modif');
    [$id] = operation($a);
    verifier_egal([], Compta::modifierOperation($a['id'], $id, [
        'date_operation' => '2026-02-10', 'sens' => 'depense', 'compte_id' => $a['banque'],
        'montant' => '12,00', 'categorie_id' => $a['depense'], 'libelle' => 'Corrigé',
    ]));
    verifier_egal('12.00', Depot::operation($a['id'], $id)['montant']);
    $d = json_decode((string) Database::valeur("SELECT details FROM journal_audit WHERE action = 'compta.operation_modifiee' AND cible_id = ?", [$id]), true);
    verifier_egal(['montant', 'libelle'], array_keys($d));
    verifier_egal(null, Compta::supprimerOperation($a['id'], $id));
    verifier_egal(null, Depot::operation($a['id'], $id));
    verifier_egal(1, (int) Database::valeur("SELECT COUNT(*) FROM journal_audit WHERE action = 'compta.operation_supprimee' AND cible_id = ?", [$id]));
});

test('compta : clôture -> report des soldes, exercice bloqué, réouverture', function () {
    $a = asbl_compta('Compta Clôture');
    $ex2025 = Exercices::courant($a['id'], '2025-06-01');
    Compta::definirSoldeOuverture($a['id'], $a['banque'], (int) $ex2025['id'], '100');
    [$id] = operation($a, ['date_operation' => '2025-11-05', 'montant' => '30']);

    verifier_egal('compta.erreur.pas_termine', Compta::cloturer($a['id'], (int) $ex2025['id'], '2025-12-31'));
    verifier_egal(null, Compta::cloturer($a['id'], (int) $ex2025['id'], '2026-01-01'));
    verifier_egal('compta.erreur.deja_cloture', Compta::cloturer($a['id'], (int) $ex2025['id'], '2026-01-01'));

    $ex2026 = Exercices::courant($a['id'], '2026-03-15');
    verifier_egal('70.00', Depot::soldesOuverture($a['id'], (int) $ex2026['id'])[$a['banque']], 'Solde reporté');

    [, $e] = operation($a, ['date_operation' => '2025-12-01']);
    verifier_vrai(isset($e['date_operation']), 'Plus de saisie dans un exercice clôturé');
    verifier_vrai(isset(Compta::modifierOperation($a['id'], $id, [])['general']));
    verifier_egal('compta.erreur.cloture', Compta::supprimerOperation($a['id'], $id));
    verifier_egal('compta.erreur.cloture', Compta::definirSoldeOuverture($a['id'], $a['banque'], (int) $ex2025['id'], '1'));

    verifier_egal(null, Compta::rouvrir($a['id'], (int) $ex2025['id']));
    verifier_egal(null, Compta::supprimerOperation($a['id'], $id), 'Modifiable après réouverture');
});

test('compta : on ne clôture pas un exercice si le précédent (avec opérations) est encore ouvert', function () {
    $a = asbl_compta('Compta Ordre', '2026-03-15');
    [$id, $e] = operation($a, ['date_operation' => '2023-03-01']);
    verifier_egal([], $e, 'Exercices antérieurs créés automatiquement (import d\'historique)');
    verifier_egal('2023', Depot::operation($a['id'], $id)['exercice']);
    $ex2025 = Exercices::courant($a['id'], '2025-06-01');
    verifier_egal('compta.erreur.precedent_ouvert', Compta::cloturer($a['id'], (int) $ex2025['id'], '2026-03-15'));
});

test('compta : module payant -> accès refusé quand l\'essai est terminé', function () {
    connecter_comme('admin@kipilo.test');
    Droits::choisirAsbl(asbl_id('Club Photo Namur'));
    verifier_exception(AccesRefuse::class, fn () => Modules::exiger('compta'));
    Droits::choisirAsbl(asbl_id('Les Amis du Parc'));
    Modules::exiger('compta');
    verifier_vrai(true);
});

test('compta : séparation des ASBL (opération d\'une autre ASBL invisible)', function () {
    $a = asbl_compta('Compta Séparée A');
    $b = asbl_compta('Compta Séparée B');
    [$id] = operation($a);
    verifier_egal(null, Depot::operation($b['id'], $id));
    verifier_egal('erreur.introuvable', Compta::supprimerOperation($b['id'], $id));
    verifier_vrai(isset(Compta::modifierOperation($b['id'], $id, [])['general']));
});

test('compta : recette créée depuis un paiement de cotisation', function () {
    $parc = asbl_id('Les Amis du Parc');
    $ex = Exercices::courant($parc);
    $co = Database::ligne('SELECT * FROM cotisations WHERE asbl_id = ? AND exercice_id = ? AND operation_id IS NULL LIMIT 1', [$parc, $ex['id']]);
    $banque = (int) Depot::compteParLibelle($parc, 'Compte courant')['id'];
    [$opId, $e] = Compta::recetteCotisation($parc, (int) $co['id'], $banque, '25.00', date('Y-m-d'), null);
    verifier_egal([], $e);
    $op = Depot::operation($parc, $opId);
    verifier_egal(['recette', '730', '25.00'], [$op['sens'], $op['code_mar'], $op['montant']]);
    verifier_egal($opId, (int) Database::valeur('SELECT operation_id FROM cotisations WHERE id = ?', [$co['id']]));
    Compta::supprimerOperation($parc, $opId);
    verifier_egal(null, Database::valeur('SELECT operation_id FROM cotisations WHERE id = ?', [$co['id']]), 'Lien retiré à la suppression');
});

test('compta : données de test cohérentes (exercice précédent clôturé et reporté)', function () {
    $parc = asbl_id('Les Amis du Parc');
    $courant = Exercices::courant($parc);
    $ouv = Depot::soldesOuverture($parc, (int) $courant['id']);
    $banque = (int) Depot::compteParLibelle($parc, 'Compte courant')['id'];
    $caisse = (int) Depot::compteParLibelle($parc, 'Caisse')['id'];
    // 1520,35 + 350 − 212,40 + 400 − 95 = 1962,95 ; caisse : 85 + 480 − 400 = 165
    verifier_egal(['1962.95', '165.00'], [$ouv[$banque], $ouv[$caisse]]);
});
