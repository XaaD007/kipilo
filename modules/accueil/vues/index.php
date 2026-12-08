<?php
/**
 * @var array $utilisateur @var ?array $asbl @var array $invitations
 * @var array $modules @var bool $peutEquipe
 */
$finEssai = null;
foreach ($modules as $m) {
    if ($m['actif'] && $m['statut'] === 'essai') {
        $finEssai = $m['date_fin'];
    }
}
?>
<h1><?= e(t('accueil.bonjour', ['prenom' => $utilisateur['prenom']])) ?></h1>

<?php foreach ($invitations as $i): ?>
    <section class="carte carte-invitation">
        <p><?= e(t('invitation.texte', ['asbl' => $i['denomination'], 'role' => t('role.' . $i['role'])])) ?></p>
        <form method="post" action="<?= e(url('asbl', 'accepter')) ?>">
            <?= champ_csrf() ?>
            <input type="hidden" name="invitation_id" value="<?= e($i['id']) ?>">
            <button type="submit" class="bouton bouton-principal"><?= e(t('invitation.accepter')) ?></button>
        </form>
    </section>
<?php endforeach; ?>

<?php if ($asbl === null): ?>
    <section class="carte">
        <h2><?= e(t('accueil.aucune_asbl.titre')) ?></h2>
        <p><?= e(t('accueil.aucune_asbl.texte')) ?></p>
        <a class="bouton bouton-principal" href="<?= e(url('asbl', 'creer')) ?>"><?= e(t('asbl.creer.titre')) ?></a>
    </section>
<?php else: ?>
    <p class="sous-titre">
        <?= e($asbl['denomination']) ?> · <?= e(t('accueil.votre_role')) ?> : <strong><?= e(t('role.' . $asbl['role'])) ?></strong>
    </p>

    <?php if ($finEssai !== null): ?>
        <div class="message message-info"><?= e(t('accueil.essai', ['date' => date_fr($finEssai)])) ?></div>
    <?php endif; ?>

    <div class="tuiles">
        <a class="tuile" href="<?= e(url('asbl', 'fiche')) ?>">
            <h2><?= e(t('asbl.fiche.titre')) ?></h2>
            <p><?= e(t('asbl.fiche.description')) ?></p>
        </a>
        <?php if ($peutEquipe): ?>
            <a class="tuile" href="<?= e(url('asbl', 'equipe')) ?>">
                <h2><?= e(t('equipe.titre')) ?></h2>
                <p><?= e(t('equipe.description')) ?></p>
            </a>
        <?php endif; ?>
        <a class="tuile" href="<?= e(url('membres')) ?>">
            <h2><?= e(t('module.membres')) ?></h2>
            <p><?= e(t('module.membres.description')) ?></p>
        </a>
        <?php if ($modules['compta']['actif'] ?? false): ?>
            <a class="tuile" href="<?= e(url('compta')) ?>">
                <h2><?= e(t('module.compta')) ?></h2>
                <p><?= e(t('module.compta.description')) ?></p>
            </a>
        <?php else: ?>
            <a class="tuile tuile-bientot" href="<?= e(url('asbl', 'fiche')) ?>">
                <h2><?= e(t('module.compta')) ?></h2>
                <p><?= e(t('module.compta.description')) ?></p>
                <span class="etiquette"><?= e(t('module.compta.inactif')) ?></span>
            </a>
        <?php endif; ?>
        <?php foreach (['import'] as $module): ?>
            <div class="tuile tuile-bientot">
                <h2><?= e(t('module.' . $module)) ?></h2>
                <p><?= e(t('module.' . $module . '.description')) ?></p>
                <span class="etiquette"><?= e(t('accueil.bientot')) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
