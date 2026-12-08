<?php
declare(strict_types=1);

namespace Kipilo\Core;

/**
 * Lecture de fichiers CSV (encodage et séparateur détectés) et export compatible Excel
 * (Belgique) : UTF-8 avec BOM, séparateur « ; ».
 */
final class Csv
{
    /**
     * @return array{entetes: string[], lignes: array<int, string[]>, separateur: string, encodage: string}
     * Les lignes entièrement vides sont ignorées ; chaque ligne a autant de cellules que d'en-têtes.
     */
    public static function lire(string $contenu): array
    {
        if (str_starts_with($contenu, "\xEF\xBB\xBF")) {
            $contenu = substr($contenu, 3);
            $encodage = 'UTF-8';
        } elseif (mb_check_encoding($contenu, 'UTF-8')) {
            $encodage = 'UTF-8';
        } else {
            $contenu = mb_convert_encoding($contenu, 'UTF-8', 'Windows-1252');
            $encodage = 'Windows-1252';
        }
        $contenu = str_replace(["\r\n", "\r"], "\n", $contenu);

        $premiere = strtok($contenu, "\n") ?: '';
        $separateur = ';';
        $max = -1;
        foreach ([';', ',', "\t", '|'] as $s) {
            $n = substr_count($premiere, $s);
            if ($n > $max) {
                $max = $n;
                $separateur = $s;
            }
        }

        $flux = fopen('php://temp', 'r+');
        fwrite($flux, $contenu);
        rewind($flux);
        $entetes = null;
        $lignes = [];
        while (($cellules = fgetcsv($flux, 0, $separateur, '"', '')) !== false) {
            $cellules = array_map(static fn ($c) => trim((string) $c), $cellules);
            if (implode('', $cellules) === '') {
                continue;
            }
            if ($entetes === null) {
                $entetes = [];
                foreach ($cellules as $i => $nom) {
                    $nom = $nom === '' ? 'Colonne ' . ($i + 1) : $nom;
                    $entetes[] = in_array($nom, $entetes, true) ? $nom . ' (' . ($i + 1) . ')' : $nom;
                }
                continue;
            }
            $cellules = array_slice(array_pad($cellules, count($entetes), ''), 0, count($entetes));
            $lignes[] = $cellules;
        }
        fclose($flux);
        return ['entetes' => $entetes ?? [], 'lignes' => $lignes, 'separateur' => $separateur, 'encodage' => $encodage];
    }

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
