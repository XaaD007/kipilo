<?php
declare(strict_types=1);

use Kipilo\Core\Database;
use Kipilo\Core\Migrations;
use Kipilo\Core\Modules;
use Kipilo\Module\Asbl\Depot as AsblDepot;
use Kipilo\Module\Asbl\Exercices;
use Kipilo\Module\Compta\Compta;
use Kipilo\Module\Compta\Depot as ComptaDepot;
use Kipilo\Module\Membres\Cotisations;
use Kipilo\Module\Membres\Depot as MembresDepot;
use Kipilo\Module\Membres\Membres;

/** Mot de passe de TOUS les comptes inventés de kipilo_test. */
const MDP_TEST = 'kipilo-test-2026';

/**
 * Vide kipilo_test, recrée la structure et y met des données inventées.
 * Refuse de s'exécuter sur une autre base que kipilo_test.
 */
function reinitialiser_base_test(): void
{
    Database::utiliserBase('test');
    $nom = Database::nomConnecte();
    if ($nom !== 'kipilo_test') {
        throw new RuntimeException("Refus : la base connectée est « $nom », pas kipilo_test.");
    }

    $pdo = Database::pdo();
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $pdo->exec('DROP TABLE `' . str_replace('`', '', $table) . '`');
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    Migrations::appliquer();
    remplir_donnees_test();
}

function remplir_donnees_test(): void
{
    $m = maintenant();
    $hash = password_hash(MDP_TEST, PASSWORD_DEFAULT);

    $utilisateurs = [
        // email, prénom, nom, super_admin, confirmé, actif
        ['super@kipilo.test',       'Sophie',  'Superadmin', 1, true,  1],
        ['admin@kipilo.test',       'Alain',   'Admin',      0, true,  1],
        ['tresorier@kipilo.test',   'Thérèse', 'Trésorier',  0, true,  1],
        ['secretaire@kipilo.test',  'Serge',   'Secrétaire', 0, true,  1],
        ['lecteur@kipilo.test',     'Léa',     'Lecteur',    0, true,  1],
        ['nouveau@kipilo.test',     'Noé',     'Nouveau',    0, true,  1],
        ['nonconfirme@kipilo.test', 'Nina',    'Attente',    0, false, 1],
        ['suspendu@kipilo.test',    'Sam',     'Suspendu',   0, true,  0],
    ];
    $ids = [];
    foreach ($utilisateurs as [$email, $prenom, $nom, $super, $confirme, $actif]) {
        $ids[$email] = Database::inserer(
            'INSERT INTO utilisateurs (email, mot_de_passe_hash, prenom, nom, email_confirme_le, actif, super_admin, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$email, $hash, $prenom, $nom, $confirme ? $m : null, $actif, $super, $m, $m]
        );
    }

    $asbls = [
        // dénomination, n° entreprise, localité, mois début exercice, suspendue
        ['Les Amis du Parc',      '0123.456.749', 'Liège', 6, 0],
        ['Club Photo Namur',      '0987.654.394', 'Namur', 1, 0],
        ['ASBL Fermée (suspendue)', null,         'Mons',  1, 1],
    ];
    $asblIds = [];
    foreach ($asbls as [$denom, $bce, $localite, $mois, $suspendue]) {
        $asblIds[$denom] = Database::inserer(
            'INSERT INTO asbl (denomination, numero_entreprise, siege_localite, exercice_debut_mois, exercice_debut_jour, suspendue, created_at, updated_at)
             VALUES (?, ?, ?, ?, 1, ?, ?, ?)',
            [$denom, $bce, $localite, $mois, $suspendue, $m, $m]
        );
    }

    $roles = [
        ['admin@kipilo.test',      'Les Amis du Parc',        'admin'],
        ['admin@kipilo.test',      'Club Photo Namur',        'lecteur'],
        ['admin@kipilo.test',      'ASBL Fermée (suspendue)', 'admin'],
        ['tresorier@kipilo.test',  'Les Amis du Parc',        'tresorier'],
        ['secretaire@kipilo.test', 'Les Amis du Parc',        'secretaire'],
        ['lecteur@kipilo.test',    'Les Amis du Parc',        'lecteur'],
        ['suspendu@kipilo.test',   'Les Amis du Parc',        'lecteur'],
    ];
    foreach ($roles as [$email, $denom, $role]) {
        Database::requete(
            'INSERT INTO utilisateur_asbl (utilisateur_id, asbl_id, role, created_at) VALUES (?, ?, ?, ?)',
            [$ids[$email], $asblIds[$denom], $role, $m]
        );
    }

    foreach ($asblIds as $asblId) {
        Exercices::initialiser($asblId);
        Membres::creerCategoriesParDefaut($asblId);
    }

    // Offre : « Les Amis du Parc » a payé tous les modules ; l'essai de « Club Photo Namur » est terminé.
    foreach (Modules::PAYANTS as $module) {
        Database::requete(
            'INSERT INTO asbl_modules (asbl_id, module, statut, date_debut, date_fin, created_at, updated_at) VALUES (?, ?, ?, ?, NULL, ?, ?)',
            [$asblIds['Les Amis du Parc'], $module, 'payant', '2025-06-01', $m, $m]
        );
    }
    Modules::demarrerEssai($asblIds['Club Photo Namur'], date('Y-m-d', strtotime('-60 days')));

    // Membres inventés des « Amis du Parc ».
    $parc = $asblIds['Les Amis du Parc'];
    $cat = [];
    foreach (MembresDepot::categories($parc) as $c) {
        $cat[(int) $c['membre_effectif']] = (int) $c['id'];
    }
    $personnes = [
        // type, nom, prénom / dénomination, forme, rue, cp, localité, email, effectif, admission, sortie, motif
        ['physique', 'Dupont',   'Marie',   null,  'Rue des Tilleuls 4',  '4000', 'Liège',   'marie.dupont@exemple.test',  1, '2019-09-15', null, null],
        ['physique', 'Martin',   'Jean',    null,  'Avenue Blonden 22',   '4000', 'Liège',   'jean.martin@exemple.test',   1, '2020-06-20', null, null],
        ['physique', 'Lambert',  'Sophie',  null,  'Rue Haute 101',       '4020', 'Liège',   null,                         1, '2021-06-12', null, null],
        ['physique', 'Peeters',  'Luc',     null,  'Quai de Rome 3',      '4000', 'Liège',   'luc.peeters@exemple.test',   1, '2018-03-01', '2025-09-30', 'demission'],
        ['physique', 'Renard',   'Claire',  null,  'Rue du Parc 8',       '4031', 'Angleur', 'claire.renard@exemple.test', 0, '2024-07-01', null, null],
        ['physique', 'Fontaine', 'Hugo',    null,  null,                  null,   null,      null,                         0, '2025-10-05', null, null],
        ['physique', 'Mertens',  'Anne',    null,  'Place Cockerill 1',   '4000', 'Liège',   'anne.mertens@exemple.test',  1, '2022-01-10', null, null],
        ['morale',   null, 'Comité de quartier Saint-Gilles', 'ASBL', 'Rue Saint-Gilles 50', '4000', 'Liège', 'contact@comite.test', 1, '2023-06-01', null, null],
    ];
    $membres = [];
    foreach ($personnes as [$type, $nom, $prenomOuDenom, $forme, $rue, $cp, $loc, $email, $effectif, $admission, $sortie, $motif]) {
        [$id] = Membres::creer($parc, [
            'type' => $type, 'nom' => $nom, 'prenom' => $type === 'physique' ? $prenomOuDenom : null,
            'denomination' => $type === 'morale' ? $prenomOuDenom : null, 'forme_legale' => $forme,
            'rue' => $rue, 'code_postal' => $cp, 'localite' => $loc, 'pays' => 'BE', 'email' => $email,
            'categorie_id' => $cat[$effectif], 'date_admission' => $admission,
        ]);
        if ($sortie !== null) {
            Membres::sortie($parc, $id, $sortie, $motif);
        }
        $membres[] = $id;
    }
    // Tarifs et cotisations de l'exercice en cours ; deux membres ont payé.
    $exercice = Exercices::courant($parc);
    Cotisations::definirTarifs($parc, (int) $exercice['id'], [$cat[1] => '25,00', $cat[0] => '10,00']);
    Cotisations::generer($parc, (int) $exercice['id']);
    foreach (array_slice(MembresDepot::cotisationsExercice($parc, (int) $exercice['id']), 0, 2) as $co) {
        Cotisations::enregistrerPaiement($parc, (int) $co['id'], [
            'montant_du' => $co['montant_du'], 'montant_paye' => $co['montant_du'],
            'date_paiement' => $exercice['date_debut'], 'mode_paiement' => 'virement',
        ]);
    }

    // Comptabilité des « Amis du Parc » : exercice précédent clôturé, exercice en cours alimenté.
    Compta::assurerParametres($parc);
    Compta::enregistrerCompte($parc, null, ['type' => 'banque', 'libelle' => 'Compte courant', 'iban' => 'BE68539007547034']);
    Compta::enregistrerCompte($parc, null, ['type' => 'caisse', 'libelle' => 'Caisse']);
    $banque = (int) ComptaDepot::compteParLibelle($parc, 'Compte courant')['id'];
    $caisse = (int) ComptaDepot::compteParLibelle($parc, 'Caisse')['id'];
    $catR = static fn (string $code) => (int) ComptaDepot::categorieParCode($parc, 'recette', $code)['id'];
    $catD = static fn (string $code) => (int) ComptaDepot::categorieParCode($parc, 'depense', $code)['id'];
    $catNom = static fn (string $libelle) => (int) ComptaDepot::categorieParLibelle($parc, 'depense', $libelle)['id'];
    $courant = Exercices::courant($parc);
    $precedent = Database::ligne('SELECT * FROM exercices WHERE asbl_id = ? AND date_fin < ? ORDER BY date_debut DESC LIMIT 1', [$parc, $courant['date_debut']]);
    Compta::definirSoldeOuverture($parc, $banque, (int) $precedent['id'], '1520,35');
    Compta::definirSoldeOuverture($parc, $caisse, (int) $precedent['id'], '85');
    $d = static fn (array $ex, int $jours) => date('Y-m-d', strtotime($ex['date_debut'] . " +$jours days"));
    $ops = [
        [$precedent, 10, 'recette', $banque, null, '350,00', $catR('733'), 'Subside communal fête de quartier', 'Ville de Liège'],
        [$precedent, 40, 'depense', $banque, null, '212,40', $catD('60'), 'Boissons fête de quartier', 'Brasserie du Coin'],
        [$precedent, 41, 'recette', $caisse, null, '480,00', $catR('70'), 'Bar fête de quartier', null],
        [$precedent, 45, 'transfert', $caisse, $banque, '400,00', null, 'Dépôt de la caisse en banque', null],
        [$precedent, 200, 'depense', $banque, null, '95,00', $catNom('Assurances'), 'Assurance RC annuelle', 'Ethias'],
        [$courant, 5, 'depense', $banque, null, '12,50', $catD('65'), 'Frais de tenue de compte', 'Banque'],
        [$courant, 20, 'depense', $caisse, null, '23,90', $catNom('Fournitures et petit matériel'), 'Petit matériel de jardinage', 'Brico'],
    ];
    foreach ($ops as [$ex, $jours, $sens, $compte, $dest, $montant, $categorie, $libelle, $tiers]) {
        if ($d($ex, $jours) <= date('Y-m-d')) {
            Compta::creerOperation($parc, [
                'date_operation' => $d($ex, $jours), 'sens' => $sens, 'compte_id' => $compte, 'compte_destination_id' => $dest,
                'montant' => $montant, 'categorie_id' => $categorie, 'libelle' => $libelle, 'tiers' => $tiers,
            ], null);
        }
    }
    Compta::cloturer($parc, (int) $precedent['id']);

    // Invitation en attente : nouveau@kipilo.test est invité comme secrétaire du Club Photo Namur.
    AsblDepot::creerInvitation($asblIds['Club Photo Namur'], 'nouveau@kipilo.test', 'secretaire',
        hash('sha256', 'invitation-de-test'), $ids['admin@kipilo.test'], date('Y-m-d H:i:s', strtotime('+14 days')));
}
