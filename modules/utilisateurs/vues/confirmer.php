<?php /** @var string $jeton @var bool $valide */ ?>
<section class="carte carte-etroite">
    <h1><?= e(t('confirmer.titre')) ?></h1>
    <?php if ($valide): ?>
        <p><?= e(t('confirmer.texte')) ?></p>
        <form method="post" action="<?= e(url('utilisateurs', 'confirmer')) ?>" class="formulaire">
            <?= champ_csrf() ?>
            <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
            <button type="submit" class="bouton bouton-principal"><?= e(t('confirmer.bouton')) ?></button>
        </form>
    <?php else: ?>
        <div class="message message-erreur" role="alert"><?= e(t('confirmer.invalide')) ?></div>
        <p><a class="bouton" href="<?= e(url('utilisateurs', 'connexion')) ?>"><?= e(t('connexion.retour')) ?></a></p>
    <?php endif; ?>
</section>
