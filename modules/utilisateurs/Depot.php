<?php
declare(strict_types=1);

namespace Kipilo\Module\Utilisateurs;

use Kipilo\Core\Database;

/** Accès SQL des comptes utilisateurs et des jetons. */
final class Depot
{
    public static function parEmail(string $email): ?array
    {
        return Database::ligne('SELECT * FROM utilisateurs WHERE email = ?', [$email]);
    }

    public static function parId(int $id): ?array
    {
        return Database::ligne('SELECT * FROM utilisateurs WHERE id = ?', [$id]);
    }

    public static function creer(string $email, string $hash, string $prenom, string $nom): int
    {
        $maintenant = maintenant();
        return Database::inserer(
            'INSERT INTO utilisateurs (email, mot_de_passe_hash, prenom, nom, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$email, $hash, $prenom, $nom, $maintenant, $maintenant]
        );
    }

    public static function confirmerEmail(int $id): void
    {
        Database::requete(
            'UPDATE utilisateurs SET email_confirme_le = COALESCE(email_confirme_le, ?), updated_at = ? WHERE id = ?',
            [maintenant(), maintenant(), $id]
        );
    }

    public static function changerMotDePasse(int $id, string $hash): void
    {
        Database::requete(
            'UPDATE utilisateurs SET mot_de_passe_hash = ?, updated_at = ? WHERE id = ?',
            [$hash, maintenant(), $id]
        );
    }

    public static function noterConnexion(int $id): void
    {
        Database::requete('UPDATE utilisateurs SET derniere_connexion = ? WHERE id = ?', [maintenant(), $id]);
    }

    public static function creerJeton(int $utilisateurId, string $type, string $hash, string $expireLe): void
    {
        Database::requete(
            'INSERT INTO jetons (utilisateur_id, type, jeton_hash, expire_le, created_at) VALUES (?, ?, ?, ?, ?)',
            [$utilisateurId, $type, $hash, $expireLe, maintenant()]
        );
    }

    /** Jeton valide : bon type, non utilisé, non expiré. */
    public static function jetonValide(string $type, string $hash): ?array
    {
        return Database::ligne(
            'SELECT * FROM jetons WHERE jeton_hash = ? AND type = ? AND utilise_le IS NULL AND expire_le > ?',
            [$hash, $type, maintenant()]
        );
    }

    /** Marque comme utilisés tous les jetons encore ouverts de ce type pour l'utilisateur. */
    public static function cloturerJetons(int $utilisateurId, string $type): void
    {
        Database::requete(
            'UPDATE jetons SET utilise_le = ? WHERE utilisateur_id = ? AND type = ? AND utilise_le IS NULL',
            [maintenant(), $utilisateurId, $type]
        );
    }
}
