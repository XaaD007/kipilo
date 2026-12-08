<?php
declare(strict_types=1);

use Kipilo\Core\Database;
use Kipilo\Core\Migrations;
use Kipilo\Core\Modules;
use Kipilo\Module\Asbl\Depot as AsblDepot;
use Kipilo\Module\Asbl\Exercices;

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
    }

    // Offre : « Les Amis du Parc » a payé tous les modules ; l'essai de « Club Photo Namur » est terminé.
    foreach (Modules::PAYANTS as $module) {
        Database::requete(
            'INSERT INTO asbl_modules (asbl_id, module, statut, date_debut, date_fin, created_at, updated_at) VALUES (?, ?, ?, ?, NULL, ?, ?)',
            [$asblIds['Les Amis du Parc'], $module, 'payant', '2025-06-01', $m, $m]
        );
    }
    Modules::demarrerEssai($asblIds['Club Photo Namur'], date('Y-m-d', strtotime('-60 days')));

    // Invitation en attente : nouveau@kipilo.test est invité comme secrétaire du Club Photo Namur.
    AsblDepot::creerInvitation($asblIds['Club Photo Namur'], 'nouveau@kipilo.test', 'secretaire',
        hash('sha256', 'invitation-de-test'), $ids['admin@kipilo.test'], date('Y-m-d H:i:s', strtotime('+14 days')));
}
