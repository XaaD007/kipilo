<?php /** @var array $utilisateurs @var array $asbls @var int $moiId */ ?>
<h1><?= e(t('menu.superadmin')) ?></h1>
<p class="sous-titre"><?= e(t('superadmin.intro')) ?></p>

<h2><?= e(t('superadmin.asbl')) ?> (<?= count($asbls) ?>)</h2>
<div class="tableau-defilant">
    <table class="tableau">
        <thead><tr>
            <th><?= e(t('champ.denomination')) ?></th><th><?= e(t('champ.numero_entreprise')) ?></th>
            <th><?= e(t('superadmin.nb_utilisateurs')) ?></th><th><?= e(t('superadmin.creee_le')) ?></th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($asbls as $a): ?>
            <tr class="<?= (int) $a['suspendue'] === 1 ? 'ligne-suspendue' : '' ?>">
                <td data-label="<?= e(t('champ.denomination')) ?>"><?= e($a['denomination']) ?></td>
                <td data-label="<?= e(t('champ.numero_entreprise')) ?>"><?= e($a['numero_entreprise']) ?></td>
                <td data-label="<?= e(t('superadmin.nb_utilisateurs')) ?>"><?= e($a['nb_utilisateurs']) ?></td>
                <td data-label="<?= e(t('superadmin.creee_le')) ?>"><?= e(date_fr($a['created_at'])) ?></td>
                <td>
                    <form method="post" action="<?= e(url('superadmin', 'basculer_asbl')) ?>"
                          data-confirmer="<?= e(t((int) $a['suspendue'] === 1 ? 'superadmin.confirmer_reactiver' : 'superadmin.confirmer_suspendre')) ?>">
                        <?= champ_csrf() ?>
                        <input type="hidden" name="id" value="<?= e($a['id']) ?>">
                        <button type="submit" class="bouton bouton-petit">
                            <?= e(t((int) $a['suspendue'] === 1 ? 'superadmin.reactiver' : 'superadmin.suspendre')) ?>
                        </button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<h2><?= e(t('superadmin.utilisateurs')) ?> (<?= count($utilisateurs) ?>)</h2>
<div class="tableau-defilant">
    <table class="tableau">
        <thead><tr>
            <th><?= e(t('champ.nom')) ?></th><th><?= e(t('champ.email')) ?></th><th><?= e(t('superadmin.confirme')) ?></th>
            <th><?= e(t('superadmin.nb_asbl')) ?></th><th><?= e(t('superadmin.derniere_connexion')) ?></th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($utilisateurs as $u): ?>
            <tr class="<?= (int) $u['actif'] === 0 ? 'ligne-suspendue' : '' ?>">
                <td data-label="<?= e(t('champ.nom')) ?>">
                    <?= e($u['prenom'] . ' ' . $u['nom']) ?>
                    <?php if ((int) $u['super_admin'] === 1): ?><span class="etiquette">super-admin</span><?php endif; ?>
                </td>
                <td data-label="<?= e(t('champ.email')) ?>"><?= e($u['email']) ?></td>
                <td data-label="<?= e(t('superadmin.confirme')) ?>"><?= e($u['email_confirme_le'] ? t('oui') : t('non')) ?></td>
                <td data-label="<?= e(t('superadmin.nb_asbl')) ?>"><?= e($u['nb_asbl']) ?></td>
                <td data-label="<?= e(t('superadmin.derniere_connexion')) ?>"><?= e(date_fr($u['derniere_connexion'])) ?></td>
                <td>
                    <?php if ((int) $u['id'] !== (int) $moiId): ?>
                        <form method="post" action="<?= e(url('superadmin', 'basculer_utilisateur')) ?>"
                              data-confirmer="<?= e(t((int) $u['actif'] === 0 ? 'superadmin.confirmer_reactiver' : 'superadmin.confirmer_suspendre')) ?>">
                            <?= champ_csrf() ?>
                            <input type="hidden" name="id" value="<?= e($u['id']) ?>">
                            <button type="submit" class="bouton bouton-petit">
                                <?= e(t((int) $u['actif'] === 0 ? 'superadmin.reactiver' : 'superadmin.suspendre')) ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
