<?php /** @var string $jeton @var bool $valide @var array $erreurs */ ?>
<section class="carte carte-etroite">
    <h1><?= e(t('mdp.nouveau.titre')) ?></h1>
    <?php if (!$valide): ?>
        <div class="message message-erreur" role="alert"><?= e(t('mdp.lien_invalide')) ?></div>
        <p><a class="bouton" href="<?= e(url('utilisateurs', 'mdp_oublie')) ?>"><?= e(t('mdp.oublie.titre')) ?></a></p>
    <?php else: ?>
        <?php if (isset($erreurs['general'])): ?>
            <div class="message message-erreur" role="alert"><?= e($erreurs['general']) ?></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('utilisateurs', 'mdp_nouveau')) ?>" class="formulaire">
            <?= champ_csrf() ?>
            <input type="hidden" name="jeton" value="<?= e($jeton) ?>">

            <label for="mot_de_passe"><?= e(t('champ.nouveau_mot_de_passe')) ?></label>
            <input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="new-password" minlength="10" required>
            <p class="aide"><?= e(t('mdp.regle')) ?></p>
            <?php if (isset($erreurs['mot_de_passe'])): ?><p class="erreur-champ"><?= e($erreurs['mot_de_passe']) ?></p><?php endif; ?>

            <label for="mot_de_passe2"><?= e(t('champ.mot_de_passe2')) ?></label>
            <input id="mot_de_passe2" name="mot_de_passe2" type="password" autocomplete="new-password" required>
            <?php if (isset($erreurs['mot_de_passe2'])): ?><p class="erreur-champ"><?= e($erreurs['mot_de_passe2']) ?></p><?php endif; ?>

            <button type="submit" class="bouton bouton-principal"><?= e(t('mdp.nouveau.bouton')) ?></button>
        </form>
    <?php endif; ?>
</section>
