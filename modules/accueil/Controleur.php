<?php
declare(strict_types=1);

namespace Kipilo\Module\Accueil;

use Kipilo\Core\Auth;
use Kipilo\Core\Droits;
use Kipilo\Core\Modules;
use Kipilo\Core\Vue;
use Kipilo\Module\Asbl\Depot as AsblDepot;

final class Controleur
{
    public function index(): void
    {
        $utilisateur = (array) Auth::utilisateur();
        $asbls = Droits::asblsDe((int) $utilisateur['id']);
        $asbl = Droits::asblActive();

        if ($asbl === null && count($asbls) === 1) {
            Droits::choisirAsbl((int) $asbls[0]['id']);
            $asbl = Droits::asblActive();
        } elseif ($asbl === null && count($asbls) > 1) {
            redirection(url('asbl', 'choisir'));
        }

        Vue::afficher('accueil/index', [
            'utilisateur' => $utilisateur,
            'asbl'        => $asbl,
            'invitations' => AsblDepot::invitationsOuvertesPour(normaliser_email($utilisateur['email'])),
            'modules'     => $asbl ? Modules::etat((int) $asbl['id']) : [],
            'peutEquipe'  => Droits::peut('utilisateurs.gerer'),
        ], t('menu.accueil'));
    }
}
