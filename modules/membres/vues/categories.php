<?php /** @var array $categories @var ?string $erreur @var bool $peutModifier */ ?>
<p><a href="<?= e(url('membres')) ?>">← <?= e(t('module.membres')) ?></a></p>
<h1><?= e(t('categories.titre')) ?></h1>
<p class="sous-titre"><?= e(t('categories.intro')) ?></p>
<?php if ($erreur): ?><div class="message message-erreur" role="alert"><?= e($erreur) ?></div><?php endif; ?>

<?php foreach ($categories as $c): ?>
    <section class="carte <?= (int) $c['actif'] === 0 ? 'carte-inactive' : '' ?>">
        <?php if ($peutModifier): ?>
            <form method="post" action="<?= e(url('membres', 'categories')) ?>" class="formulaire">
                <?= champ_csrf() ?>
                <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                <label for="libelle-<?= e($c['id']) ?>"><?= e(t('categories.libelle')) ?></label>
                <input id="libelle-<?= e($c['id']) ?>" name="libelle" maxlength="100" value="<?= e($c['libelle']) ?>">
                <label class="choix-case"><input type="checkbox" name="membre_effectif" value="1" <?= (int) $c['membre_effectif'] === 1 ? 'checked' : '' ?>>
                    <span><?= e(t('categories.effectif')) ?><br><small><?= e(t('categories.aide_effectif')) ?></small></span></label>
                <label class="choix-case"><input type="checkbox" name="actif" value="1" <?= (int) $c['actif'] === 1 ? 'checked' : '' ?>>
                    <span><?= e(t('categories.active')) ?></span></label>
                <p class="aide"><?= e(t('categories.nb_membres', ['n' => $c['nb_membres']])) ?></p>
                <button type="submit" class="bouton"><?= e(t('bouton.enregistrer')) ?></button>
            </form>
        <?php else: ?>
            <strong><?= e($c['libelle']) ?></strong>
            <?= (int) $c['membre_effectif'] === 1 ? ' – ' . e(t('categories.effectif_court')) : '' ?>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php if ($peutModifier): ?>
    <h2><?= e(t('categories.ajouter')) ?></h2>
    <form method="post" action="<?= e(url('membres', 'categories')) ?>" class="formulaire carte">
        <?= champ_csrf() ?>
        <label for="libelle-nouveau"><?= e(t('categories.libelle')) ?></label>
        <input id="libelle-nouveau" name="libelle" maxlength="100" placeholder="<?= e(t('categories.exemple')) ?>">
        <label class="choix-case"><input type="checkbox" name="membre_effectif" value="1">
            <span><?= e(t('categories.effectif')) ?></span></label>
        <button type="submit" class="bouton bouton-principal"><?= e(t('categories.ajouter')) ?></button>
    </form>
<?php endif; ?>
