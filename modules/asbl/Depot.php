<?php
declare(strict_types=1);

namespace Kipilo\Module\Asbl;

use Kipilo\Core\Database;

/** Accès SQL : fiche ASBL, équipe (utilisateurs + rôles), invitations. */
final class Depot
{
    public const CHAMPS = [
        'denomination', 'numero_entreprise', 'siege_rue', 'siege_code_postal', 'siege_localite', 'siege_pays',
        'email', 'iban', 'statut_tva', 'agreee_dons', 'exercice_debut_mois', 'exercice_debut_jour',
    ];

    public static function parId(int $id): ?array
    {
        return Database::ligne('SELECT * FROM asbl WHERE id = ?', [$id]);
    }

    public static function idParNumero(string $numero, int $saufId = 0): ?int
    {
        $id = Database::valeur('SELECT id FROM asbl WHERE numero_entreprise = ? AND id <> ?', [$numero, $saufId]);
        return $id === null ? null : (int) $id;
    }

    public static function creer(array $d): int
    {
        $colonnes = implode(', ', self::CHAMPS);
        $marques = implode(', ', array_fill(0, count(self::CHAMPS), '?'));
        $valeurs = array_map(static fn ($c) => $d[$c], self::CHAMPS);
        return Database::inserer(
            "INSERT INTO asbl ($colonnes, created_at, updated_at) VALUES ($marques, ?, ?)",
            [...$valeurs, maintenant(), maintenant()]
        );
    }

    public static function modifier(int $id, array $d): void
    {
        $sets = implode(', ', array_map(static fn ($c) => "$c = ?", self::CHAMPS));
        $valeurs = array_map(static fn ($c) => $d[$c], self::CHAMPS);
        Database::requete("UPDATE asbl SET $sets, updated_at = ? WHERE id = ?", [...$valeurs, maintenant(), $id]);
    }

    public static function ajouterMembreEquipe(int $asblId, int $utilisateurId, string $role): void
    {
        Database::requete(
            'INSERT INTO utilisateur_asbl (utilisateur_id, asbl_id, role, created_at) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE role = VALUES(role)',
            [$utilisateurId, $asblId, $role, maintenant()]
        );
    }

    public static function equipe(int $asblId): array
    {
        return Database::lignes(
            'SELECT u.id, u.prenom, u.nom, u.email, u.actif, ua.role, ua.created_at
               FROM utilisateur_asbl ua JOIN utilisateurs u ON u.id = ua.utilisateur_id
              WHERE ua.asbl_id = ?
              ORDER BY FIELD(ua.role, \'admin\', \'tresorier\', \'secretaire\', \'lecteur\'), u.nom, u.prenom',
            [$asblId]
        );
    }

    public static function roleDe(int $asblId, int $utilisateurId): ?string
    {
        $r = Database::valeur('SELECT role FROM utilisateur_asbl WHERE asbl_id = ? AND utilisateur_id = ?', [$asblId, $utilisateurId]);
        return $r === null ? null : (string) $r;
    }

    public static function nbAdmins(int $asblId): int
    {
        return (int) Database::valeur("SELECT COUNT(*) FROM utilisateur_asbl WHERE asbl_id = ? AND role = 'admin'", [$asblId]);
    }

    public static function changerRole(int $asblId, int $utilisateurId, string $role): void
    {
        Database::requete('UPDATE utilisateur_asbl SET role = ? WHERE asbl_id = ? AND utilisateur_id = ?', [$role, $asblId, $utilisateurId]);
    }

    public static function retirer(int $asblId, int $utilisateurId): void
    {
        Database::requete('DELETE FROM utilisateur_asbl WHERE asbl_id = ? AND utilisateur_id = ?', [$asblId, $utilisateurId]);
    }

    public static function creerInvitation(int $asblId, string $email, string $role, string $hash, int $parId, string $expire): int
    {
        return Database::inserer(
            'INSERT INTO invitations (asbl_id, email, role, jeton_hash, invite_par, expire_le, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$asblId, $email, $role, $hash, $parId, $expire, maintenant()]
        );
    }

    /** Invitations encore ouvertes (non acceptées, non annulées, non expirées). */
    private const INVITATION_OUVERTE = 'i.acceptee_le IS NULL AND i.annulee_le IS NULL AND i.expire_le > ?';

    public static function invitationsOuvertes(int $asblId): array
    {
        return Database::lignes(
            'SELECT i.* FROM invitations i WHERE i.asbl_id = ? AND ' . self::INVITATION_OUVERTE . ' ORDER BY i.created_at DESC',
            [$asblId, maintenant()]
        );
    }

    public static function invitationsOuvertesPour(string $email): array
    {
        return Database::lignes(
            'SELECT i.*, a.denomination FROM invitations i JOIN asbl a ON a.id = i.asbl_id
              WHERE i.email = ? AND a.suspendue = 0 AND ' . self::INVITATION_OUVERTE . ' ORDER BY i.created_at',
            [$email, maintenant()]
        );
    }

    public static function invitationOuverte(int $id): ?array
    {
        return Database::ligne(
            'SELECT i.*, a.denomination FROM invitations i JOIN asbl a ON a.id = i.asbl_id
              WHERE i.id = ? AND a.suspendue = 0 AND ' . self::INVITATION_OUVERTE,
            [$id, maintenant()]
        );
    }

    public static function invitationParJeton(string $hash): ?array
    {
        return Database::ligne(
            'SELECT i.*, a.denomination FROM invitations i JOIN asbl a ON a.id = i.asbl_id
              WHERE i.jeton_hash = ? AND a.suspendue = 0 AND ' . self::INVITATION_OUVERTE,
            [$hash, maintenant()]
        );
    }

    public static function cloturerInvitation(int $id, string $colonne): void
    {
        if (!in_array($colonne, ['acceptee_le', 'annulee_le'], true)) {
            throw new \InvalidArgumentException('Colonne invalide');
        }
        Database::requete("UPDATE invitations SET $colonne = ? WHERE id = ?", [maintenant(), $id]);
    }

    /** Annule les invitations ouvertes pour cette adresse dans cette ASBL (avant d'en créer une nouvelle). */
    public static function annulerInvitationsPour(int $asblId, string $email): void
    {
        Database::requete(
            'UPDATE invitations SET annulee_le = ? WHERE asbl_id = ? AND email = ? AND acceptee_le IS NULL AND annulee_le IS NULL',
            [maintenant(), $asblId, $email]
        );
    }
}
