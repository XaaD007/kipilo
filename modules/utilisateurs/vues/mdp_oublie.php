<section class="carte carte-etroite">
    <h1><?= e(t('mdp.oublie.titre')) ?></h1>
    <p><?= e(t('mdp.oublie.intro')) ?></p>
    <form method="post" action="<?= e(url('utilisateurs', 'mdp_oublie')) ?>" class="formulaire">
        <?= champ_csrf() ?>
        <label for="email"><?= e(t('champ.email')) ?></label>
        <input id="email" name="email" type="email" autocomplete="email" required>
        <button type="submit" class="bouton bouton-principal"><?= e(t('mdp.oublie.bouton')) ?></button>
    </form>
    <p class="liens-secondaires"><a href="<?= e(url('utilisateurs', 'connexion')) ?>"><?= e(t('connexion.retour')) ?></a></p>
</section>
