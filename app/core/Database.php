<?php
declare(strict_types=1);

namespace Kipilo\Core;

use PDO;
use PDOStatement;

/**
 * Connexion PDO unique. Toutes les requêtes passent par des requêtes préparées.
 * La base utilisée ('test' ou 'reel') vient de la config ; les tests forcent 'test'.
 */
final class Database
{
    private static ?PDO $pdo = null;
    private static ?string $base = null;

    public static function utiliserBase(string $base): void
    {
        if (!in_array($base, ['test', 'reel'], true)) {
            throw new \InvalidArgumentException("Base inconnue : $base");
        }
        self::$base = $base;
        self::$pdo = null;
    }

    public static function base(): string
    {
        return self::$base ?? (string) Config::get('base', 'test');
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c = Config::get('bases.' . self::base());
            if (!is_array($c)) {
                throw new \RuntimeException('Configuration de base de données manquante.');
            }
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['hote'], $c['port'], $c['nom']);
            self::$pdo = new PDO($dsn, $c['utilisateur'], $c['mot_de_passe'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }

    /** Nom réel de la base connectée (garde-fou des tests). */
    public static function nomConnecte(): string
    {
        return (string) self::pdo()->query('SELECT DATABASE()')->fetchColumn();
    }

    public static function requete(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function ligne(string $sql, array $params = []): ?array
    {
        $ligne = self::requete($sql, $params)->fetch();
        return $ligne === false ? null : $ligne;
    }

    public static function lignes(string $sql, array $params = []): array
    {
        return self::requete($sql, $params)->fetchAll();
    }

    public static function valeur(string $sql, array $params = []): mixed
    {
        $v = self::requete($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function inserer(string $sql, array $params = []): int
    {
        self::requete($sql, $params);
        return (int) self::pdo()->lastInsertId();
    }

    /** Exécute $fn dans une transaction ; si une transaction est déjà ouverte, s'y joint. */
    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) {
            return $fn();
        }
        $pdo->beginTransaction();
        try {
            $resultat = $fn();
            $pdo->commit();
            return $resultat;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
