<?php
declare(strict_types=1);

namespace Kipilo\Module\Superadmin;

use Kipilo\Core\Audit;
use Kipilo\Core\Auth;
use Kipilo\Core\PageIntrouvable;
use Kipilo\Core\Vue;

final class Controleur
{
    public function index(): void
    {
        Vue::afficher('superadmin/index', [
            'utilisateurs' => Depot::utilisateurs(),
            'asbls'        => Depot::asbls(),
            'moiId'        => Auth::id(),
        ], t('menu.superadmin'));
    }

    public function basculerUtilisateur(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === Auth::id()) {
            flash('erreur', t('superadmin.pas_soi_meme'));
            redirection(url('superadmin'));
        }
        $actif = Depot::basculerUtilisateur($id);
        if ($actif === null) {
            throw new PageIntrouvable();
        }
        Audit::journaliser($actif ? 'superadmin.utilisateur_reactive' : 'superadmin.utilisateur_suspendu', 'utilisateurs', $id, [], null);
        flash('succes', t($actif ? 'superadmin.utilisateur_reactive' : 'superadmin.utilisateur_suspendu'));
        redirection(url('superadmin'));
    }

    public function basculerAsbl(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $suspendue = Depot::basculerAsbl($id);
        if ($suspendue === null) {
            throw new PageIntrouvable();
        }
        Audit::journaliser($suspendue ? 'superadmin.asbl_suspendue' : 'superadmin.asbl_reactivee', 'asbl', $id, [], $id);
        flash('succes', t($suspendue ? 'superadmin.asbl_suspendue' : 'superadmin.asbl_reactivee'));
        redirection(url('superadmin'));
    }
}
