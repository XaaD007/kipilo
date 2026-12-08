<?php
declare(strict_types=1);

// Mini-outil de tests de Kipilo (sans dépendance).

use Kipilo\Core\Auth;
use Kipilo\Core\Database;
use Kipilo\Core\Droits;

final class EchecTest extends Exception
{
}

/** @var array<int, array{0: string, 1: callable}> */
$GLOBALS['__tests'] = [];

function test(string $nom, callable $fn): void
{
    $GLOBALS['__tests'][] = [$nom, $fn];
}

function verifier_vrai(mixed $valeur, string $message = ''): void
{
    if ($valeur !== true) {
        throw new EchecTest(($message ?: 'Attendu : vrai') . ' — obtenu : ' . var_export($valeur, true));
    }
}

function verifier_faux(mixed $valeur, string $message = ''): void
{
    if ($valeur !== false) {
        throw new EchecTest(($message ?: 'Attendu : faux') . ' — obtenu : ' . var_export($valeur, true));
    }
}

function verifier_egal(mixed $attendu, mixed $obtenu, string $message = ''): void
{
    if ($attendu !== $obtenu) {
        throw new EchecTest(($message ?: 'Valeurs différentes')
            . ' — attendu : ' . var_export($attendu, true) . ', obtenu : ' . var_export($obtenu, true));
    }
}

function verifier_contient(string $aiguille, string $texte, string $message = ''): void
{
    if (!str_contains($texte, $aiguille)) {
        throw new EchecTest(($message ?: 'Texte attendu absent') . " — « $aiguille » introuvable");
    }
}

/** Vérifie que $fn lève une exception de la classe donnée. */
function verifier_exception(string $classe, callable $fn, string $message = ''): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e instanceof $classe) {
            return;
        }
        throw new EchecTest(($message ?: "Exception $classe attendue") . ' — obtenue : ' . get_class($e) . ' : ' . $e->getMessage());
    }
    throw new EchecTest(($message ?: "Exception $classe attendue") . ' — aucune exception');
}

/** Simule un utilisateur connecté (sans passer par le formulaire). */
function connecter_comme(string $email): int
{
    $id = (int) Database::valeur('SELECT id FROM utilisateurs WHERE email = ?', [$email]);
    if ($id === 0) {
        throw new RuntimeException("Compte de test inconnu : $email");
    }
    $_SESSION = ['utilisateur_id' => $id];
    Auth::oublierCache();
    Droits::oublierCache();
    return $id;
}

function asbl_id(string $denomination): int
{
    return (int) Database::valeur('SELECT id FROM asbl WHERE denomination = ?', [$denomination]);
}

/** Extrait le jeton d'un lien contenu dans un e-mail. */
function jeton_du_mail(string $texte): string
{
    if (!preg_match('/jeton=([a-f0-9]{64})/', $texte, $m)) {
        throw new EchecTest("Aucun lien avec jeton dans l'e-mail");
    }
    return $m[1];
}
