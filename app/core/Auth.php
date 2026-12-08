<?php
declare(strict_types=1);

namespace Kipilo\Core;

/** Utilisateur connecté (session). Les règles d'inscription/connexion sont dans modules/utilisateurs. */
final class Auth
{
    private static ?array $utilisateur = null;
    private static bool $charge = false;

    public static function ouvrirSession(int $utilisateurId): void
    {
        Session::regenerer();
        $_SESSION = ['utilisateur_id' => $utilisateurId, '_derniere_activite' => time()];
        Csrf::renouveler();
        self::$charge = false;
    }

    public static function fermerSession(): void
    {
        $_SESSION = [];
        Session::regenerer();
        self::$charge = false;
        self::$utilisateur = null;
    }

    public static function id(): ?int
    {
        $u = self::utilisateur();
        return $u === null ? null : (int) $u['id'];
    }

    /** Relu en base à chaque requête : un compte suspendu est déconnecté immédiatement. */
    public static function utilisateur(): ?array
    {
        if (!self::$charge) {
            self::$charge = true;
            self::$utilisateur = null;
            $id = $_SESSION['utilisateur_id'] ?? null;
            if ($id !== null) {
                $u = Database::ligne(
                    'SELECT id, email, prenom, nom, super_admin, actif FROM utilisateurs WHERE id = ?',
                    [(int) $id]
                );
                if ($u !== null && (int) $u['actif'] === 1) {
                    self::$utilisateur = $u;
                } else {
                    $_SESSION = [];
                }
            }
        }
        return self::$utilisateur;
    }

    public static function estConnecte(): bool
    {
        return self::utilisateur() !== null;
    }

    public static function estSuperAdmin(): bool
    {
        $u = self::utilisateur();
        return $u !== null && (int) $u['super_admin'] === 1;
    }

    /** À appeler après une modification de l'utilisateur en base (tests, changement de statut). */
    public static function oublierCache(): void
    {
        self::$charge = false;
    }
}
