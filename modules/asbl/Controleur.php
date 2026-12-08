<?php
declare(strict_types=1);

namespace Kipilo\Module\Asbl;

use Kipilo\Core\AccesRefuse;
use Kipilo\Core\Auth;
use Kipilo\Core\Droits;
use Kipilo\Core\Vue;

final class Controleur
{
    public function formChoisir(): void
    {
        Vue::afficher('asbl/choisir', [
            'asbls'   => Droits::asblsDe((int) Auth::id()),
            'activeId'=> Droits::asblActive()['id'] ?? null,
        ], t('asbl.choisir.titre'));
    }

    public function choisir(): void
    {
        if (!Droits::choisirAsbl((int) ($_POST['asbl_id'] ?? 0))) {
            throw new AccesRefuse(t('erreur.acces_refuse'));
        }
        redirection(url('accueil'));
    }
}
