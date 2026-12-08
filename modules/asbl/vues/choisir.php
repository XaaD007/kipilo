<?php /** @var array $asbls @var ?int $activeId */ ?>
<h1><?= e(t('asbl.choisir.titre')) ?></h1>

<?php if ($asbls === []): ?>
    <section class="carte"><p><?= e(t('accueil.aucune_asbl.texte')) ?></p></section>
<?php else: ?>
    <ul class="liste-choix">
        <?php foreach ($asbls as $a): ?>
            <li>
                <form method="post" action="<?= e(url('asbl', 'choisir')) ?>">
                    <?= champ_csrf() ?>
                    <input type="hidden" name="asbl_id" value="<?= e($a['id']) ?>">
                    <button type="submit" class="choix<?= (int) $a['id'] === (int) $activeId ? ' choix-actif' : '' ?>">
                        <strong><?= e($a['denomination']) ?></strong>
                        <span><?= e(t('role.' . $a['role'])) ?></span>
                    </button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<p><a class="bouton" href="<?= e(url('asbl', 'creer')) ?>"><?= e(t('asbl.creer.titre')) ?></a></p>
