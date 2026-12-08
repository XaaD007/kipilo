<?php /** @var array $erreurs @var string $email */ ?>
<section class="carte carte-etroite">
    <img class="carte-logo" src="assets/img/kipilo-logo.svg" alt="Kipilo" width="200" height="61">
    <h1><?= e(t('connexion.titre')) ?></h1>

    <?php if (isset($erreurs['general'])): ?>
        <div class="message message-erreur" role="alert"><?= e($erreurs['general']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('utilisateurs', 'connexion')) ?>" class="formulaire">
        <?= champ_csrf() ?>
        <label for="email"><?= e(t('champ.email')) ?></label>
        <input id="email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>">

        <label for="mot_de_passe"><?= e(t('champ.mot_de_passe')) ?></label>
        <input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="current-password" required>

        <button type="submit" class="bouton bouton-principal"><?= e(t('connexion.bouton')) ?></button>
    </form>

    <p class="liens-secondaires">
        <a href="<?= e(url('utilisateurs', 'mdp_oublie')) ?>"><?= e(t('connexion.mdp_oublie')) ?></a><br>
        <?= e(t('connexion.pas_de_compte')) ?>
        <a href="<?= e(url('utilisateurs', 'inscription')) ?>"><?= e(t('connexion.inscrire')) ?></a>
    </p>
</section>
