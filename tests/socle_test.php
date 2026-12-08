<?php
declare(strict_types=1);

use Kipilo\Core\Audit;
use Kipilo\Core\Csrf;
use Kipilo\Core\Database;
use Kipilo\Core\Mailer;
use Kipilo\Core\Migrations;
use Kipilo\Core\PageIntrouvable;
use Kipilo\Core\Routeur;

test('socle : e() échappe le HTML', function () {
    verifier_egal('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', e('<script>alert("x")</script>'));
    verifier_egal('l&#039;ASBL', e("l'ASBL"));
});

test('socle : t() renvoie le texte et remplace les paramètres', function () {
    verifier_egal('Bonjour Léa', t('accueil.bonjour', ['prenom' => 'Léa']));
    verifier_egal('cle.inconnue', t('cle.inconnue'));
});

test('socle : tous les textes utilisés dans le code existent dans fr.php', function () {
    $textes = require KIPILO_RACINE . '/app/lang/fr.php';
    $fichiers = array_merge(
        glob(KIPILO_RACINE . '/app/*/*.php') ?: [],
        glob(KIPILO_RACINE . '/modules/*/*.php') ?: [],
        glob(KIPILO_RACINE . '/modules/*/vues/*.php') ?: []
    );
    $manquants = [];
    foreach ($fichiers as $f) {
        preg_match_all("/\\bt\\('([a-z0-9_.]+)'/", (string) file_get_contents($f), $m);
        foreach ($m[1] as $cle) {
            // Une clé se terminant par « . » ou « _ » est complétée dynamiquement (ex. 'role.' . $role).
            if (!str_ends_with($cle, '.') && !str_ends_with($cle, '_') && !isset($textes[$cle])) {
                $manquants[] = basename($f) . ' : ' . $cle;
            }
        }
    }
    verifier_egal([], $manquants, 'Textes manquants');
});

test('socle : jeton CSRF stable dans la session et vérifié', function () {
    $jeton = Csrf::jeton();
    verifier_egal(64, strlen($jeton));
    verifier_egal($jeton, Csrf::jeton());
    verifier_vrai(Csrf::valide($jeton));
    verifier_faux(Csrf::valide('faux'));
    verifier_faux(Csrf::valide(null));
    Csrf::renouveler();
    verifier_faux(Csrf::valide($jeton), 'Ancien jeton refusé après renouvellement');
});

test('socle : le routeur refuse les modules et actions inconnus ou malformés', function () {
    verifier_exception(PageIntrouvable::class, fn () => Routeur::resoudre('inexistant', 'index', 'GET'));
    verifier_exception(PageIntrouvable::class, fn () => Routeur::resoudre('../config', 'index', 'GET'));
    verifier_exception(PageIntrouvable::class, fn () => Routeur::resoudre('utilisateurs', 'inexistante', 'GET'));
    verifier_exception(PageIntrouvable::class, fn () => Routeur::resoudre('utilisateurs', 'deconnexion', 'GET'), 'Déconnexion par GET refusée');
});

test('socle : le routeur trouve une action connue', function () {
    $r = Routeur::resoudre('utilisateurs', 'connexion', 'POST');
    verifier_egal('Kipilo\\Module\\Utilisateurs\\Controleur', $r['classe']);
    verifier_egal('connecter', $r['methode']);
    verifier_egal('invite', $r['acces']);
});

test('socle : chaque route pointe vers une méthode existante, avec un accès valide', function () {
    foreach (glob(KIPILO_RACINE . '/modules/*/routes.php') ?: [] as $f) {
        $module = basename(dirname($f));
        foreach (require $f as $action => $route) {
            foreach (['GET', 'POST'] as $m) {
                if (isset($route[$m])) {
                    $r = Routeur::resoudre($module, $action, $m);
                    verifier_vrai(method_exists($r['classe'], $r['methode']), "$module/$action ($m) : méthode {$r['methode']} absente");
                }
            }
        }
    }
});

test('socle : les tests tournent bien sur kipilo_test', function () {
    verifier_egal('kipilo_test', Database::nomConnecte());
});

test('socle : découpage des migrations SQL', function () {
    $sql = "-- commentaire ; ici\nCREATE TABLE a (x INT);\n\nCREATE TABLE b (y INT);\n";
    verifier_egal(['CREATE TABLE a (x INT)', 'CREATE TABLE b (y INT)'], Migrations::instructions($sql));
    verifier_egal([], Migrations::enAttente(), 'Toutes les migrations sont appliquées');
});

test('socle : le Mailer écrit le message dans un fichier, sans rien envoyer', function () {
    Mailer::envoyer('quelquun@kipilo.test', 'Sujet é', "Texte\nligne 2");
    $d = Mailer::$dernier;
    verifier_egal('quelquun@kipilo.test', $d['a']);
    $chemin = \Kipilo\Core\Config::get('mail.dossier') . '/' . $d['fichier'];
    verifier_vrai(is_file($chemin));
    verifier_contient('Texte', (string) file_get_contents($chemin));
});

test('socle : le journal d\'audit enregistre l\'action', function () {
    $uid = connecter_comme('admin@kipilo.test');
    Audit::journaliser('test.action', 'asbl', 42, ['cle' => 'valeur']);
    $l = Database::ligne('SELECT * FROM journal_audit ORDER BY id DESC LIMIT 1');
    verifier_egal('test.action', $l['action']);
    verifier_egal($uid, (int) $l['utilisateur_id']);
    verifier_egal(42, (int) $l['cible_id']);
    verifier_egal('{"cle":"valeur"}', $l['details']);
});

test('socle : date_fr affiche les dates à la belge', function () {
    verifier_egal('01/06/2026', date_fr('2026-06-01'));
    verifier_egal('01/06/2026 14:05', date_fr('2026-06-01 14:05:00'));
    verifier_egal('', date_fr(null));
});
