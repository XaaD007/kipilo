<?php
declare(strict_types=1);

use Kipilo\Core\Config;
use Kipilo\Core\Csrf;

/** Échappe un texte pour l'affichage HTML. À utiliser pour TOUT texte affiché. */
function e(mixed $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Texte de l'interface (app/lang/fr.php), avec remplacement de {param}. */
function t(string $cle, array $params = []): string
{
    static $textes = null;
    $textes ??= require KIPILO_RACINE . '/app/lang/fr.php';
    $texte = $textes[$cle] ?? $cle;
    foreach ($params as $nom => $valeur) {
        $texte = str_replace('{' . $nom . '}', (string) $valeur, $texte);
    }
    return $texte;
}

/** URL interne : url('membres', 'liste', ['id' => 3]). */
function url(string $module, string $action = 'index', array $params = []): string
{
    return 'index.php?' . http_build_query(['m' => $module, 'a' => $action] + $params);
}

/** URL absolue (liens envoyés par e-mail). */
function url_absolue(string $module, string $action = 'index', array $params = []): string
{
    return rtrim((string) Config::get('url_base'), '/') . '/' . url($module, $action, $params);
}

function redirection(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashs(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Champ caché CSRF à placer dans chaque formulaire POST. */
function champ_csrf(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::jeton()) . '">';
}

/** Date et heure courantes (heure belge), format SQL. Ne jamais utiliser NOW() en SQL. */
function maintenant(): string
{
    return date('Y-m-d H:i:s');
}

/** Affichage belge d'une date SQL : 2026-06-01 -> 01/06/2026. */
function date_fr(?string $date): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $ts = strtotime($date);
    return $ts === false ? '' : (strlen($date) > 10 ? date('d/m/Y H:i', $ts) : date('d/m/Y', $ts));
}

/** Texte comparable : minuscules, sans accents ni ponctuation, espaces simples. « Élodie  D'Hondt » -> « elodie d hondt ». */
function normaliser_texte(?string $texte): string
{
    $t = mb_strtolower(trim((string) $texte));
    $t = strtr($t, [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'å' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e',
        'ë' => 'e', 'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ö' => 'o',
        'õ' => 'o', 'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y', 'œ' => 'oe', 'æ' => 'ae', 'ß' => 'ss',
    ]);
    $t = preg_replace('/[^a-z0-9@.]+/', ' ', $t) ?? '';
    return trim(preg_replace('/\s+/', ' ', $t) ?? '');
}

/** Nom affiché d'une personne : « Dupont Marie » ou « Club X (ASBL) ». */
function nom_personne(array $p): string
{
    if (($p['type'] ?? 'physique') === 'morale') {
        return trim(($p['denomination'] ?? '') . (!empty($p['forme_legale']) ? ' (' . $p['forme_legale'] . ')' : ''));
    }
    return trim(($p['nom'] ?? '') . ' ' . ($p['prenom'] ?? ''));
}

/** Montant affiché à la belge : « 1.234,50 € ». */
function montant(string|int|null $m): string
{
    return \Kipilo\Core\Montant::afficher($m);
}

/** IBAN lisible par groupes de 4 : BE68 5390 0754 7034. */
function format_iban(string $iban): string
{
    return trim(chunk_split(strtoupper(preg_replace('/\s+/', '', $iban) ?? ''), 4, ' '));
}

function ip_client(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
}

function normaliser_email(string $email): string
{
    return mb_strtolower(trim($email));
}
