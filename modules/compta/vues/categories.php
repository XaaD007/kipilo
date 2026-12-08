<?php /** @var array $categories @var ?string $erreur @var bool $peutModifier */ ?>
<h1><?= e(t('compta.categories')) ?></h1>
<?php require __DIR__ . '/_navigation.php'; ?>
<p class="sous-titre"><?= e(t('compta.categories_intro')) ?></p>
<?php if ($erreur): ?><div class="message message-erreur" role="alert"><?= e($erreur) ?></div><?php endif; ?>

<?php foreach (['recette', 'depense'] as $sens): ?>
    <h2><?= e(t('sens.' . $sens . 's')) ?></h2>
    <?php foreach ($categories as $c): if ($c['sens'] !== $sens) { continue; } ?>
        <?php if ($peutModifier): ?>
            <form method="post" action="<?= e(url('compta', 'categories')) ?>" class="formulaire-ligne carte <?= (int) $c['actif'] === 0 ? 'carte-inactive' : '' ?>">
                <?= champ_csrf() ?>
                <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                <input name="code_mar" value="<?= e($c['code_mar']) ?>" maxlength="10" class="champ-code" aria-label="<?= e(t('compta.code')) ?>" placeholder="<?= e(t('compta.code')) ?>">
                <input name="libelle" value="<?= e($c['libelle']) ?>" maxlength="100" aria-label="<?= e(t('categories.libelle')) ?>">
                <label class="en-ligne"><input type="checkbox" name="actif" value="1" <?= (int) $c['actif'] === 1 ? 'checked' : '' ?>> <?= e(t('compta.active')) ?></label>
                <button type="submit" class="bouton bouton-petit"><?= e(t('bouton.enregistrer')) ?></button>
                <small><?= e(t('compta.nb_operations_cat', ['n' => $c['nb_operations']])) ?></small>
            </form>
        <?php else: ?>
            <p><?= $c['code_mar'] ? e($c['code_mar']) . ' – ' : '' ?><?= e($c['libelle']) ?></p>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endforeach; ?>

<?php if ($peutModifier): ?>
    <h2><?= e(t('compta.ajouter_categorie')) ?></h2>
    <form method="post" action="<?= e(url('compta', 'categories')) ?>" class="formulaire carte">
        <?= champ_csrf() ?>
        <div class="choix-type">
            <label class="choix-case"><input type="radio" name="sens" value="depense" checked> <span><?= e(t('sens.depense')) ?></span></label>
            <label class="choix-case"><input type="radio" name="sens" value="recette"> <span><?= e(t('sens.recette')) ?></span></label>
        </div>
        <label for="libelle-nouvelle"><?= e(t('categories.libelle')) ?></label>
        <input id="libelle-nouvelle" name="libelle" maxlength="100">
        <label for="code-nouvelle"><?= e(t('compta.code')) ?></label>
        <input id="code-nouvelle" name="code_mar" maxlength="10" class="champ-code" inputmode="numeric">
        <p class="aide"><?= e(t('compta.aide_code')) ?></p>
        <button type="submit" class="bouton bouton-principal"><?= e(t('compta.ajouter_categorie')) ?></button>
    </form>
<?php endif; ?>
