<?php
declare(strict_types=1);

namespace Kipilo\Core;

/** Export CSV compatible Excel (Belgique) : UTF-8 avec BOM, séparateur « ; ». */
final class Csv
{
    public static function contenu(array $entetes, array $lignes): string
    {
        $flux = fopen('php://temp', 'r+');
        fwrite($flux, "\xEF\xBB\xBF");
        fputcsv($flux, $entetes, ';', '"', '');
        foreach ($lignes as $ligne) {
            fputcsv($flux, array_map([self::class, 'cellule'], $ligne), ';', '"', '');
        }
        rewind($flux);
        $csv = (string) stream_get_contents($flux);
        fclose($flux);
        return $csv;
    }

    public static function envoyer(string $nomFichier, array $entetes, array $lignes): never
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $nomFichier) . '"');
        echo self::contenu($entetes, $lignes);
        exit;
    }

    /** Neutralise les formules (=, +, -, @) qu'Excel exécuterait à l'ouverture. */
    public static function cellule(mixed $valeur): string
    {
        $v = (string) ($valeur ?? '');
        return $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) && !preg_match('/^-?\d+([.,]\d+)?$/', $v)
            ? "'" . $v
            : $v;
    }
}
