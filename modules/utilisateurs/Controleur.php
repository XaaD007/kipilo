<?php
declare(strict_types=1);

namespace Kipilo\Module\Utilisateurs;

use Kipilo\Core\Audit;
use Kipilo\Core\Auth;
use Kipilo\Core\Droits;
use Kipilo\Core\Vue;

final class Controleur
{
    public function formConnexion(array $erreurs = [], string $email = ''): void
    {
        Vue::afficher('utilisateurs/connexion', ['erreurs' => $erreurs, 'email' => $email], t('connexion.titre'));
    }

    public function connecter(): void
    {
        $email = (string) ($_POST['email'] ?? '');
        $resultat = Comptes::connecter($email, (string) ($_POST['mot_de_passe'] ?? ''), ip_client());
        if (!$resultat['ok']) {
            $this->formConnexion(['general' => t('connexion.erreur.' . $resultat['erreur'])], $email);
            return;
        }

        $uid = (int) $resultat['utilisateur']['id'];
        // Page à rouvrir après connexion (ex. lien d'invitation) : uniquement une adresse interne.
        $apres = (string) ($_SESSION['apres_connexion'] ?? '');
        Auth::ouvrirSession($uid);
        if (preg_match('/^index\.php\?m=[a-z]+&a=[a-z_]+(&jeton=[a-f0-9]{64})?$/', $apres)) {
            redirection($apres);
        }
        $asbls = Droits::asblsDe($uid);
        if (count($asbls) === 1) {
            Droits::choisirAsbl((int) $asbls[0]['id']);
        }
        flash('succes', t('connexion.bienvenue', ['prenom' => $resultat['utilisateur']['prenom']]));
        redirection(url('accueil'));
    }

    public function formInscription(array $erreurs = [], array $valeurs = []): void
    {
        Vue::afficher('utilisateurs/inscription', ['erreurs' => $erreurs, 'v' => $valeurs], t('inscription.titre'));
    }

    public function inscrire(): void
    {
        $v = [
            'prenom' => (string) ($_POST['prenom'] ?? ''),
            'nom'    => (string) ($_POST['nom'] ?? ''),
            'email'  => (string) ($_POST['email'] ?? ''),
        ];
        $erreurs = Comptes::inscrire(
            $v['prenom'],
            $v['nom'],
            $v['email'],
            (string) ($_POST['mot_de_passe'] ?? ''),
            (string) ($_POST['mot_de_passe2'] ?? ''),
            ip_client()
        );
        if ($erreurs !== []) {
            $this->formInscription($erreurs, $v);
            return;
        }
        redirection(url('utilisateurs', 'inscription_envoyee'));
    }

    public function inscriptionEnvoyee(): void
    {
        Vue::afficher('utilisateurs/message', [
            'titre' => t('inscription.envoyee.titre'),
            'texte' => t('inscription.envoyee.texte'),
        ], t('inscription.envoyee.titre'));
    }

    /** Le lien de l'e-mail affiche un bouton : la confirmation se fait en POST (jamais de modification par GET). */
    public function formConfirmer(): void
    {
        $jeton = (string) ($_GET['jeton'] ?? '');
        Vue::afficher('utilisateurs/confirmer', [
            'jeton'  => $jeton,
            'valide' => Comptes::jetonValide('confirmation', $jeton) !== null,
        ], t('confirmer.titre'));
    }

    public function confirmer(): void
    {
        if (Comptes::confirmerEmail((string) ($_POST['jeton'] ?? ''))) {
            flash('succes', t('confirmer.ok'));
        } else {
            flash('erreur', t('confirmer.invalide'));
        }
        redirection(url(Auth::estConnecte() ? 'accueil' : 'utilisateurs', Auth::estConnecte() ? 'index' : 'connexion'));
    }

    public function formMdpOublie(): void
    {
        Vue::afficher('utilisateurs/mdp_oublie', [], t('mdp.oublie.titre'));
    }

    public function mdpOublie(): void
    {
        Comptes::demanderReinitialisation((string) ($_POST['email'] ?? ''), ip_client());
        Vue::afficher('utilisateurs/message', [
            'titre' => t('mdp.oublie.titre'),
            'texte' => t('mdp.oublie.envoye'),
        ], t('mdp.oublie.titre'));
    }

    public function formMdpNouveau(array $erreurs = []): void
    {
        $jeton = (string) ($_GET['jeton'] ?? $_POST['jeton'] ?? '');
        Vue::afficher('utilisateurs/mdp_nouveau', [
            'jeton'   => $jeton,
            'valide'  => Comptes::jetonValide('mot_de_passe', $jeton) !== null,
            'erreurs' => $erreurs,
        ], t('mdp.nouveau.titre'));
    }

    public function mdpNouveau(): void
    {
        $erreurs = Comptes::reinitialiserMotDePasse(
            (string) ($_POST['jeton'] ?? ''),
            (string) ($_POST['mot_de_passe'] ?? ''),
            (string) ($_POST['mot_de_passe2'] ?? '')
        );
        if ($erreurs !== []) {
            $this->formMdpNouveau($erreurs);
            return;
        }
        if (Auth::estConnecte()) {
            Auth::fermerSession();
        }
        flash('succes', t('mdp.nouveau.ok'));
        redirection(url('utilisateurs', 'connexion'));
    }

    public function deconnexion(): void
    {
        Audit::journaliser('utilisateur.deconnexion', 'utilisateurs', Auth::id());
        Auth::fermerSession();
        flash('info', t('deconnexion.ok'));
        redirection(url('utilisateurs', 'connexion'));
    }
}
