<?php
declare(strict_types=1);

namespace Kipilo\Module\Accueil;

use Kipilo\Core\Auth;
use Kipilo\Core\Droits;
use Kipilo\Core\Vue;

final class Controleur
{
    public function index(): void
    {
        $asbls = Droits::asblsDe((int) Auth::id());
        $asbl = Droits::asblActive();

        if ($asbl === null && count($asbls) === 1) {
            Droits::choisirAsbl((int) $asbls[0]['id']);
            $asbl = Droits::asblActive();
        } elseif ($asbl === null && count($asbls) > 1) {
            redirection(url('asbl', 'choisir'));
        }

        Vue::afficher('accueil/index', [
            'utilisateur' => Auth::utilisateur(),
            'asbl'        => $asbl,
        ], t('menu.accueil'));
    }
}
