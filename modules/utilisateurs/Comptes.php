<?php
declare(strict_types=1);

namespace Kipilo\Module\Utilisateurs;

use Kipilo\Core\Audit;
use Kipilo\Core\Limiteur;
use Kipilo\Core\Mailer;

/**
 * Règles métier des comptes : inscription, confirmation, connexion, mot de passe oublié.
 * Ne touche pas à la session (le contrôleur s'en charge) : tout est testable.
 */
final class Comptes
{
    public const MDP_MIN = 10;
    public const MDP_MAX = 72;               // limite de bcrypt
    public const CONNEXION_MAX_EMAIL = 5;    // échecs par adresse sur 15 min
    public const CONNEXION_MAX_IP = 20;      // échecs par IP sur 15 min
    public const INSCRIPTION_MAX_IP = 5;     // inscriptions par IP sur 1 h
    public const MDP_OUBLIE_MAX = 3;         // demandes par adresse sur 1 h
    private const DUREE_CONFIRMATION = 48 * 3600;
    private const DUREE_MDP = 3600;

    /** @return array<string,string> erreurs par champ (vide = succès) */
    public static function inscrire(string $prenom, string $nom, string $email, string $mdp, string $mdp2, string $ip): array
    {
        $prenom = trim($prenom);
        $nom = trim($nom);
        $email = normaliser_email($email);

        $erreurs = [];
        if ($prenom === '' || mb_strlen($prenom) > 100) {
            $erreurs['prenom'] = t('champ.obligatoire');
        }
        if ($nom === '' || mb_strlen($nom) > 100) {
            $erreurs['nom'] = t('champ.obligatoire');
        }
        if (!self::emailValide($email)) {
            $erreurs['email'] = t('champ.email_invalide');
        }
        $erreurs += self::verifierMotDePasse($mdp, $mdp2, $email);
        if ($erreurs !== []) {
            return $erreurs;
        }

        if (Limiteur::compter('inscription', 'ip', $ip, 60, false) >= self::INSCRIPTION_MAX_IP) {
            return ['general' => t('erreur.trop_tentatives')];
        }
        Limiteur::noter('inscription', $email, $ip, true);

        $existant = Depot::parEmail($email);
        if ($existant !== null) {
            // Même réponse qu'une inscription réussie : on ne révèle pas quelles adresses ont un compte.
            Mailer::envoyer($email, t('mail.compte_existant.sujet'), t('mail.compte_existant.texte', [
                'prenom' => $existant['prenom'],
                'lien'   => url_absolue('utilisateurs', 'mdp_oublie'),
            ]));
            return [];
        }

        $id = Depot::creer($email, password_hash($mdp, PASSWORD_DEFAULT), $prenom, $nom);
        Audit::journaliser('utilisateur.inscription', 'utilisateurs', $id, [], null, $id);
        self::envoyerConfirmation($id, $email, $prenom);
        return [];
    }

    public static function envoyerConfirmation(int $id, string $email, string $prenom): void
    {
        $jeton = self::nouveauJeton($id, 'confirmation', self::DUREE_CONFIRMATION);
        Mailer::envoyer($email, t('mail.confirmation.sujet'), t('mail.confirmation.texte', [
            'prenom' => $prenom,
            'lien'   => url_absolue('utilisateurs', 'confirmer', ['jeton' => $jeton]),
        ]));
    }

    public static function jetonValide(string $type, string $jeton): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $jeton)) {
            return null;
        }
        return Depot::jetonValide($type, hash('sha256', $jeton));
    }

    public static function confirmerEmail(string $jeton): bool
    {
        $j = self::jetonValide('confirmation', $jeton);
        if ($j === null) {
            return false;
        }
        $uid = (int) $j['utilisateur_id'];
        Depot::confirmerEmail($uid);
        Depot::cloturerJetons($uid, 'confirmation');
        Audit::journaliser('utilisateur.email_confirme', 'utilisateurs', $uid, [], null, $uid);
        return true;
    }

    /**
     * @return array{ok: bool, erreur?: string, utilisateur?: array}
     * Erreurs possibles : identifiants, trop_tentatives, non_confirme, suspendu.
     */
    public static function connecter(string $email, string $mdp, string $ip): array
    {
        $email = normaliser_email($email);

        if (Limiteur::compter('connexion', 'email', $email, 15, true) >= self::CONNEXION_MAX_EMAIL
            || Limiteur::compter('connexion', 'ip', $ip, 15, true) >= self::CONNEXION_MAX_IP) {
            return ['ok' => false, 'erreur' => 'trop_tentatives'];
        }

        $u = Depot::parEmail($email);
        // Vérification même si le compte n'existe pas : temps de réponse identique.
        static $hashFactice = null;
        $hashFactice ??= password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
        $hash = $u['mot_de_passe_hash'] ?? $hashFactice;
        $mdpOk = password_verify($mdp, $hash) && $u !== null;

        if (!$mdpOk) {
            Limiteur::noter('connexion', $email, $ip, false);
            return ['ok' => false, 'erreur' => 'identifiants'];
        }
        if ((int) $u['actif'] !== 1) {
            Limiteur::noter('connexion', $email, $ip, false);
            return ['ok' => false, 'erreur' => 'suspendu'];
        }
        if ($u['email_confirme_le'] === null) {
            self::envoyerConfirmation((int) $u['id'], $email, (string) $u['prenom']);
            return ['ok' => false, 'erreur' => 'non_confirme'];
        }

        Limiteur::noter('connexion', $email, $ip, true);
        if (password_needs_rehash($u['mot_de_passe_hash'], PASSWORD_DEFAULT)) {
            Depot::changerMotDePasse((int) $u['id'], password_hash($mdp, PASSWORD_DEFAULT));
        }
        Depot::noterConnexion((int) $u['id']);
        Audit::journaliser('utilisateur.connexion', 'utilisateurs', (int) $u['id'], [], null, (int) $u['id']);
        return ['ok' => true, 'utilisateur' => $u];
    }

    /** Envoie un lien si le compte existe et est actif. Ne révèle jamais si l'adresse existe. */
    public static function demanderReinitialisation(string $email, string $ip): void
    {
        $email = normaliser_email($email);
        if (!self::emailValide($email)
            || Limiteur::compter('mot_de_passe', 'email', $email, 60, false) >= self::MDP_OUBLIE_MAX
            || Limiteur::compter('mot_de_passe', 'ip', $ip, 60, false) >= self::CONNEXION_MAX_IP) {
            return;
        }
        Limiteur::noter('mot_de_passe', $email, $ip, true);

        $u = Depot::parEmail($email);
        if ($u === null || (int) $u['actif'] !== 1) {
            return;
        }
        $jeton = self::nouveauJeton((int) $u['id'], 'mot_de_passe', self::DUREE_MDP);
        Mailer::envoyer($email, t('mail.mdp.sujet'), t('mail.mdp.texte', [
            'prenom' => $u['prenom'],
            'lien'   => url_absolue('utilisateurs', 'mdp_nouveau', ['jeton' => $jeton]),
        ]));
    }

    /** @return array<string,string> erreurs (vide = succès) */
    public static function reinitialiserMotDePasse(string $jeton, string $mdp, string $mdp2): array
    {
        $j = self::jetonValide('mot_de_passe', $jeton);
        if ($j === null) {
            return ['general' => t('mdp.lien_invalide')];
        }
        $u = Depot::parId((int) $j['utilisateur_id']);
        if ($u === null || (int) $u['actif'] !== 1) {
            return ['general' => t('mdp.lien_invalide')];
        }
        $erreurs = self::verifierMotDePasse($mdp, $mdp2, (string) $u['email']);
        if ($erreurs !== []) {
            return $erreurs;
        }
        $uid = (int) $u['id'];
        Depot::changerMotDePasse($uid, password_hash($mdp, PASSWORD_DEFAULT));
        Depot::cloturerJetons($uid, 'mot_de_passe');
        Depot::confirmerEmail($uid);   // l'utilisateur a prouvé qu'il reçoit les e-mails
        Audit::journaliser('utilisateur.mot_de_passe_reinitialise', 'utilisateurs', $uid, [], null, $uid);
        return [];
    }

    /** @return array<string,string> */
    public static function verifierMotDePasse(string $mdp, string $mdp2, string $email): array
    {
        if (mb_strlen($mdp) < self::MDP_MIN) {
            return ['mot_de_passe' => t('mdp.trop_court', ['min' => self::MDP_MIN])];
        }
        if (strlen($mdp) > self::MDP_MAX) {
            return ['mot_de_passe' => t('mdp.trop_long', ['max' => self::MDP_MAX])];
        }
        if ($email !== '' && mb_strtolower($mdp) === $email) {
            return ['mot_de_passe' => t('mdp.egal_email')];
        }
        if ($mdp !== $mdp2) {
            return ['mot_de_passe2' => t('mdp.differents')];
        }
        return [];
    }

    public static function emailValide(string $email): bool
    {
        return strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /** Crée un jeton aléatoire ; seule son empreinte SHA-256 est stockée. Renvoie le jeton en clair. */
    private static function nouveauJeton(int $utilisateurId, string $type, int $dureeSecondes): string
    {
        Depot::cloturerJetons($utilisateurId, $type);
        $jeton = bin2hex(random_bytes(32));
        Depot::creerJeton($utilisateurId, $type, hash('sha256', $jeton), date('Y-m-d H:i:s', time() + $dureeSecondes));
        return $jeton;
    }
}
