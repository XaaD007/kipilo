<?php
declare(strict_types=1);

namespace Kipilo\Core;

final class Config
{
    private static array $valeurs = [];

    public static function charger(array $valeurs): void
    {
        self::$valeurs = $valeurs;
    }

    /** Lecture par chemin pointé : Config::get('mail.mode'). */
    public static function get(string $cle, mixed $defaut = null): mixed
    {
        $valeur = self::$valeurs;
        foreach (explode('.', $cle) as $partie) {
            if (!is_array($valeur) || !array_key_exists($partie, $valeur)) {
                return $defaut;
            }
            $valeur = $valeur[$partie];
        }
        return $valeur;
    }

    public static function definir(string $cle, mixed $valeur): void
    {
        $ref = &self::$valeurs;
        foreach (explode('.', $cle) as $partie) {
            if (!isset($ref[$partie]) || !is_array($ref[$partie])) {
                $ref[$partie] = [];
            }
            $ref = &$ref[$partie];
        }
        $ref = $valeur;
    }

    public static function estLocal(): bool
    {
        return self::get('env') === 'local';
    }
}
