<?php /** @var array $utilisateur @var ?array $asbl */ ?>
<h1><?= e(t('accueil.bonjour', ['prenom' => $utilisateur['prenom']])) ?></h1>

<?php if ($asbl === null): ?>
    <section class="carte">
        <h2><?= e(t('accueil.aucune_asbl.titre')) ?></h2>
        <p><?= e(t('accueil.aucune_asbl.texte')) ?></p>
    </section>
<?php else: ?>
    <p class="sous-titre">
        <?= e($asbl['denomination']) ?> · <?= e(t('accueil.votre_role')) ?> : <strong><?= e(t('role.' . $asbl['role'])) ?></strong>
    </p>
    <div class="tuiles">
        <?php foreach (['membres', 'compta', 'import'] as $module): ?>
            <div class="tuile tuile-bientot">
                <h2><?= e(t('module.' . $module)) ?></h2>
                <p><?= e(t('module.' . $module . '.description')) ?></p>
                <span class="etiquette"><?= e(t('accueil.bientot')) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
