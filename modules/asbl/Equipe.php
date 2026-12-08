<?php
declare(strict_types=1);

namespace Kipilo\Module\Asbl;

use Kipilo\Core\Audit;
use Kipilo\Core\Droits;
use Kipilo\Core\Mailer;
use Kipilo\Core\Validation;

/**
 * Équipe d'une ASBL : invitations, rôles, retrait.
 * Une invitation est liée à une adresse e-mail : seul le compte qui a cette adresse peut l'accepter.
 * Une ASBL garde toujours au moins un administrateur.
 */
final class Equipe
{
    private const DUREE_INVITATION = 14 * 24 * 3600;

    /** @return ?string clé d'erreur (null = succès) */
    public static function inviter(int $asblId, string $email, string $role, array $invitePar): ?string
    {
        $email = Validation::email($email);
        if ($email === null) {
            return 'champ.email_invalide';
        }
        if (!in_array($role, Droits::ROLES, true)) {
            return 'equipe.erreur.role';
        }
        foreach (Depot::equipe($asblId) as $m) {
            if ($m['email'] === $email) {
                return 'equipe.erreur.deja_membre';
            }
        }
        $asbl = Depot::parId($asblId);
        if ($asbl === null) {
            return 'erreur.introuvable';
        }

        Depot::annulerInvitationsPour($asblId, $email);
        $jeton = bin2hex(random_bytes(32));
        $id = Depot::creerInvitation($asblId, $email, $role, hash('sha256', $jeton), (int) $invitePar['id'],
            date('Y-m-d H:i:s', time() + self::DUREE_INVITATION));

        Mailer::envoyer($email, t('mail.invitation.sujet', ['asbl' => $asbl['denomination']]), t('mail.invitation.texte', [
            'qui'  => $invitePar['prenom'] . ' ' . $invitePar['nom'],
            'asbl' => $asbl['denomination'],
            'role' => t('role.' . $role),
            'lien' => url_absolue('asbl', 'invitation', ['jeton' => $jeton]),
        ]));
        Audit::journaliser('equipe.invitation', 'invitations', $id, ['email' => $email, 'role' => $role], $asblId);
        return null;
    }

    public static function invitationParJeton(string $jeton): ?array
    {
        return preg_match('/^[a-f0-9]{64}$/', $jeton) ? Depot::invitationParJeton(hash('sha256', $jeton)) : null;
    }

    /** @return ?string clé d'erreur (null = succès) */
    public static function accepter(?array $invitation, array $utilisateur): ?string
    {
        if ($invitation === null) {
            return 'invitation.invalide';
        }
        if (normaliser_email((string) $utilisateur['email']) !== $invitation['email']) {
            return 'invitation.autre_adresse';
        }
        $asblId = (int) $invitation['asbl_id'];
        $uid = (int) $utilisateur['id'];
        if (Depot::roleDe($asblId, $uid) === null) {
            Depot::ajouterMembreEquipe($asblId, $uid, (string) $invitation['role']);
        }
        Depot::cloturerInvitation((int) $invitation['id'], 'acceptee_le');
        Audit::journaliser('equipe.invitation_acceptee', 'invitations', (int) $invitation['id'], [], $asblId, $uid);
        return null;
    }

    public static function annulerInvitation(int $asblId, int $invitationId): bool
    {
        $inv = Depot::invitationOuverte($invitationId);
        if ($inv === null || (int) $inv['asbl_id'] !== $asblId) {
            return false;
        }
        Depot::cloturerInvitation($invitationId, 'annulee_le');
        Audit::journaliser('equipe.invitation_annulee', 'invitations', $invitationId, ['email' => $inv['email']], $asblId);
        return true;
    }

    /** @return ?string clé d'erreur (null = succès) */
    public static function changerRole(int $asblId, int $utilisateurId, string $role): ?string
    {
        if (!in_array($role, Droits::ROLES, true)) {
            return 'equipe.erreur.role';
        }
        $actuel = Depot::roleDe($asblId, $utilisateurId);
        if ($actuel === null) {
            return 'erreur.introuvable';
        }
        if ($actuel === 'admin' && $role !== 'admin' && Depot::nbAdmins($asblId) <= 1) {
            return 'equipe.erreur.dernier_admin';
        }
        Depot::changerRole($asblId, $utilisateurId, $role);
        Audit::journaliser('equipe.role', 'utilisateurs', $utilisateurId, ['avant' => $actuel, 'apres' => $role], $asblId);
        return null;
    }

    /** @return ?string clé d'erreur (null = succès) */
    public static function retirer(int $asblId, int $utilisateurId): ?string
    {
        $actuel = Depot::roleDe($asblId, $utilisateurId);
        if ($actuel === null) {
            return 'erreur.introuvable';
        }
        if ($actuel === 'admin' && Depot::nbAdmins($asblId) <= 1) {
            return 'equipe.erreur.dernier_admin';
        }
        Depot::retirer($asblId, $utilisateurId);
        Audit::journaliser('equipe.retrait', 'utilisateurs', $utilisateurId, ['role' => $actuel], $asblId);
        return null;
    }
}
