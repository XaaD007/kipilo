<?php
declare(strict_types=1);

namespace Kipilo\Module\Asbl;

use Kipilo\Core\AccesRefuse;
use Kipilo\Core\Auth;
use Kipilo\Core\Droits;
use Kipilo\Core\Modules;
use Kipilo\Core\Vue;

final class Controleur
{
    public function formChoisir(): void
    {
        Vue::afficher('asbl/choisir', [
            'asbls'    => Droits::asblsDe((int) Auth::id()),
            'activeId' => Droits::asblActive()['id'] ?? null,
        ], t('asbl.choisir.titre'));
    }

    public function choisir(): void
    {
        if (!Droits::choisirAsbl((int) ($_POST['asbl_id'] ?? 0))) {
            throw new AccesRefuse(t('erreur.acces_refuse'));
        }
        redirection(url('accueil'));
    }

    // ---- Création et fiche ----------------------------------------------------------

    public function formCreer(array $erreurs = [], ?array $v = null): void
    {
        $v ??= ['statut_tva' => 'non_assujettie', 'exercice_debut_mois' => 1, 'exercice_debut_jour' => 1];
        Vue::afficher('asbl/creer', ['erreurs' => $erreurs, 'v' => $v], t('asbl.creer.titre'));
    }

    public function creer(): void
    {
        [$id, $erreurs] = Asbls::creer($_POST, (int) Auth::id());
        if ($id === null) {
            $this->formCreer($erreurs, $_POST);
            return;
        }
        Droits::choisirAsbl($id);
        flash('succes', t('asbl.creer.ok', ['jours' => Modules::ESSAI_JOURS]));
        redirection(url('asbl', 'fiche'));
    }

    public function fiche(): void
    {
        Droits::exiger('asbl.voir');
        $asblId = Droits::asblId();
        Exercices::courant($asblId);   // crée l'exercice en cours s'il manque
        Vue::afficher('asbl/fiche', [
            'asbl'      => Depot::parId($asblId),
            'exercices' => Exercices::liste($asblId),
            'modules'   => Modules::etat($asblId),
            'peutModifier' => Droits::peut('asbl.modifier'),
            'peutEquipe'   => Droits::peut('utilisateurs.gerer'),
        ], t('asbl.fiche.titre'));
    }

    public function formModifier(array $erreurs = [], ?array $v = null): void
    {
        Droits::exiger('asbl.modifier');
        Vue::afficher('asbl/modifier', [
            'erreurs' => $erreurs,
            'v'       => $v ?? Depot::parId(Droits::asblId()),
        ], t('asbl.modifier.titre'));
    }

    public function modifier(): void
    {
        Droits::exiger('asbl.modifier');
        $erreurs = Asbls::modifier(Droits::asblId(), $_POST);
        if ($erreurs !== []) {
            $this->formModifier($erreurs, $_POST);
            return;
        }
        flash('succes', t('asbl.modifier.ok'));
        redirection(url('asbl', 'fiche'));
    }

    // ---- Équipe -----------------------------------------------------------------------

    public function equipe(array $erreurs = [], array $v = []): void
    {
        Droits::exiger('utilisateurs.gerer');
        $asblId = Droits::asblId();
        Vue::afficher('asbl/equipe', [
            'equipe'      => Depot::equipe($asblId),
            'invitations' => Depot::invitationsOuvertes($asblId),
            'moiId'       => Auth::id(),
            'erreurs'     => $erreurs,
            'v'           => $v,
        ], t('equipe.titre'));
    }

    public function inviter(): void
    {
        Droits::exiger('utilisateurs.gerer');
        $email = (string) ($_POST['email'] ?? '');
        $role = (string) ($_POST['role'] ?? '');
        $erreur = Equipe::inviter(Droits::asblId(), $email, $role, (array) Auth::utilisateur());
        if ($erreur !== null) {
            $this->equipe(['email' => t($erreur)], ['email' => $email, 'role' => $role]);
            return;
        }
        flash('succes', t('equipe.invitation_envoyee', ['email' => normaliser_email($email)]));
        redirection(url('asbl', 'equipe'));
    }

    public function role(): void
    {
        Droits::exiger('utilisateurs.gerer');
        $erreur = Equipe::changerRole(Droits::asblId(), (int) ($_POST['utilisateur_id'] ?? 0), (string) ($_POST['role'] ?? ''));
        flash($erreur === null ? 'succes' : 'erreur', t($erreur ?? 'equipe.role_modifie'));
        Droits::oublierCache();   // l'admin a peut-être changé son propre rôle
        redirection(Droits::peut('utilisateurs.gerer') ? url('asbl', 'equipe') : url('accueil'));
    }

    public function retirer(): void
    {
        Droits::exiger('utilisateurs.gerer');
        $uid = (int) ($_POST['utilisateur_id'] ?? 0);
        $erreur = Equipe::retirer(Droits::asblId(), $uid);
        flash($erreur === null ? 'succes' : 'erreur', t($erreur ?? 'equipe.retire'));
        if ($erreur === null && $uid === Auth::id()) {
            unset($_SESSION['asbl_id']);
            redirection(url('accueil'));
        }
        redirection(url('asbl', 'equipe'));
    }

    public function annulerInvitation(): void
    {
        Droits::exiger('utilisateurs.gerer');
        $ok = Equipe::annulerInvitation(Droits::asblId(), (int) ($_POST['invitation_id'] ?? 0));
        flash($ok ? 'succes' : 'erreur', t($ok ? 'equipe.invitation_annulee' : 'erreur.introuvable'));
        redirection(url('asbl', 'equipe'));
    }

    // ---- Invitation reçue -------------------------------------------------------------

    /** Lien reçu par e-mail. Si la personne n'est pas connectée, on la ramène ici après connexion. */
    public function formInvitation(): void
    {
        $jeton = (string) ($_GET['jeton'] ?? '');
        $invitation = Equipe::invitationParJeton($jeton);
        if ($invitation !== null && !Auth::estConnecte()) {
            $_SESSION['apres_connexion'] = url('asbl', 'invitation', ['jeton' => $jeton]);
        }
        Vue::afficher('asbl/invitation', [
            'invitation'  => $invitation,
            'jeton'       => $jeton,
            'utilisateur' => Auth::utilisateur(),
        ], t('invitation.titre'));
    }

    public function accepterInvitation(): void
    {
        if (!Auth::estConnecte()) {
            redirection(url('utilisateurs', 'connexion'));
        }
        $invitation = Equipe::invitationParJeton((string) ($_POST['jeton'] ?? ''));
        $this->apresAcceptation($invitation, Equipe::accepter($invitation, (array) Auth::utilisateur()));
    }

    /** Depuis l'accueil : invitation en attente pour l'adresse du compte connecté. */
    public function accepter(): void
    {
        $invitation = Depot::invitationOuverte((int) ($_POST['invitation_id'] ?? 0));
        $this->apresAcceptation($invitation, Equipe::accepter($invitation, (array) Auth::utilisateur()));
    }

    private function apresAcceptation(?array $invitation, ?string $erreur): void
    {
        if ($erreur !== null) {
            flash('erreur', t($erreur));
            redirection(url('accueil'));
        }
        Droits::choisirAsbl((int) $invitation['asbl_id']);
        flash('succes', t('invitation.acceptee', ['asbl' => $invitation['denomination']]));
        redirection(url('accueil'));
    }
}
