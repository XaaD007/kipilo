<?php
declare(strict_types=1);

namespace Kipilo\Core;

/** Contrôles de format communs. Chaque méthode renvoie la valeur normalisée, ou null si invalide. */
final class Validation
{
    /** Numéro d'entreprise belge (BCE) : 10 chiffres, contrôle modulo 97. Renvoie « 0123.456.749 ». */
    public static function numeroEntreprise(string $valeur): ?string
    {
        $chiffres = preg_replace('/\D/', '', preg_replace('/^BE/i', '', trim($valeur)) ?? '') ?? '';
        if (strlen($chiffres) === 9) {
            $chiffres = '0' . $chiffres;          // ancien format à 9 chiffres
        }
        if (!preg_match('/^[01]\d{9}$/', $chiffres)) {
            return null;
        }
        $controle = 97 - ((int) substr($chiffres, 0, 8) % 97);
        if ($controle !== (int) substr($chiffres, 8, 2)) {
            return null;
        }
        return substr($chiffres, 0, 4) . '.' . substr($chiffres, 4, 3) . '.' . substr($chiffres, 7, 3);
    }

    /** IBAN (tous pays), contrôle modulo 97. Renvoie l'IBAN sans espaces, en majuscules. */
    public static function iban(string $valeur): ?string
    {
        $iban = strtoupper(preg_replace('/\s+/', '', $valeur) ?? '');
        if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{10,30}$/', $iban)) {
            return null;
        }
        if (str_starts_with($iban, 'BE') && strlen($iban) !== 16) {
            return null;
        }
        $reordonne = substr($iban, 4) . substr($iban, 0, 4);
        $numerique = '';
        foreach (str_split($reordonne) as $c) {
            $numerique .= ctype_alpha($c) ? (string) (ord($c) - 55) : $c;
        }
        $reste = 0;
        foreach (str_split($numerique, 7) as $bloc) {
            $reste = (int) (($reste . $bloc)) % 97;
        }
        return $reste === 1 ? $iban : null;
    }

    public static function email(string $valeur): ?string
    {
        $email = normaliser_email($valeur);
        return strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : null;
    }

    /** Date « 2026-06-01 » (champ date) ou « 01/06/2026 » -> « 2026-06-01 », ou null si invalide. */
    public static function date(string $valeur): ?string
    {
        $v = trim($valeur);
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $v, $m)) {
            [$a, $mo, $j] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $v, $m)) {
            [$j, $mo, $a] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }
        return $a >= 1900 && $a <= 2100 && checkdate($mo, $j, $a) ? sprintf('%04d-%02d-%02d', $a, $mo, $j) : null;
    }

    /** Texte libre : espaces retirés, longueur maximale. Chaîne vide -> null. */
    public static function texte(mixed $valeur, int $max): ?string
    {
        $texte = trim((string) $valeur);
        return $texte === '' ? null : mb_substr($texte, 0, $max);
    }
}
