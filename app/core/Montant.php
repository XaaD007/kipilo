<?php
declare(strict_types=1);

namespace Kipilo\Core;

/**
 * Montants en euros, sans jamais passer par des nombres à virgule flottante.
 * Format interne : chaîne SQL « 1234.50 ». Calculs : en centimes (entiers).
 */
final class Montant
{
    /** Saisie utilisateur (« 12,5 », « 1.234,56 », « 1 234.56 », « -3 ») -> « 12.50 », ou null si invalide. */
    public static function lire(string $saisie, bool $negatifAutorise = false): ?string
    {
        $s = str_replace(["\u{00A0}", "\u{202F}", ' ', '€'], '', trim($saisie));
        if ($s === '') {
            return null;
        }
        // Le dernier séparateur suivi de 1 ou 2 chiffres est la virgule décimale ; les autres sont des milliers.
        // Séparateurs de milliers acceptés seulement par groupes de 3 chiffres (« 1.234.567 »).
        $milliers = static fn (string $e): bool => $e === '' || (bool) preg_match('/^(\d+|\d{1,3}([.,]\d{3})+)$/', $e);
        if (preg_match('/^(-?)([\d.,]*?)([.,])(\d{1,2})$/', $s, $m)) {
            // Le séparateur décimal ne peut pas aussi servir de séparateur de milliers.
            if (!$milliers($m[2]) || str_contains($m[2], $m[3])) {
                return null;
            }
            $entier = str_replace(['.', ','], '', $m[2]);
            $s = $m[1] . ($entier === '' ? '0' : $entier) . '.' . $m[4];
        } else {
            if (!$milliers(ltrim($s, '-'))) {
                return null;
            }
            $s = str_replace(['.', ','], '', $s);
        }
        if (!preg_match('/^(-?)(\d{1,10})(?:\.(\d{1,2}))?$/', $s, $m)) {
            return null;
        }
        if ($m[1] === '-' && !$negatifAutorise) {
            return null;
        }
        return self::depuisCentimes(((int) $m[2] * 100 + (int) str_pad($m[3] ?? '0', 2, '0')) * ($m[1] === '-' ? -1 : 1));
    }

    public static function centimes(string|int|null $montant): int
    {
        $montant = (string) ($montant ?? '0');
        if (!preg_match('/^(-?)(\d+)(?:\.(\d{1,2}))?$/', $montant, $m)) {
            throw new \InvalidArgumentException("Montant invalide : $montant");
        }
        return ((int) $m[2] * 100 + (int) str_pad($m[3] ?? '0', 2, '0')) * ($m[1] === '-' ? -1 : 1);
    }

    public static function depuisCentimes(int $centimes): string
    {
        $signe = $centimes < 0 ? '-' : '';
        $c = abs($centimes);
        return $signe . intdiv($c, 100) . '.' . str_pad((string) ($c % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Affichage belge : 1234.5 -> « 1.234,50 € ». */
    public static function afficher(string|int|null $montant, bool $symbole = true): string
    {
        $c = self::centimes($montant);
        $entier = number_format(intdiv(abs($c), 100), 0, ',', '.');
        $texte = ($c < 0 ? '-' : '') . $entier . ',' . str_pad((string) (abs($c) % 100), 2, '0', STR_PAD_LEFT);
        return $symbole ? $texte . "\u{00A0}€" : $texte;
    }

    /** Pour pré-remplir un champ : « 1234.50 » -> « 1234,50 ». */
    public static function pourSaisie(string|int|null $montant): string
    {
        return $montant === null || $montant === '' ? '' : str_replace('.', ',', self::depuisCentimes(self::centimes($montant)));
    }
}
