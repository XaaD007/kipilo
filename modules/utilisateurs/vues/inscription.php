<?php /** @var array $erreurs @var array $v */ ?>
<section class="carte carte-etroite">
    <img class="carte-logo" src="assets/img/kipilo-logo.svg" alt="Kipilo" width="200" height="61">
    <h1><?= e(t('inscription.titre')) ?></h1>
    <p><?= e(t('inscription.intro')) ?></p>

    <?php if (isset($erreurs['general'])): ?>
        <div class="message message-erreur" role="alert"><?= e($erreurs['general']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('utilisateurs', 'inscription')) ?>" class="formulaire" novalidate>
        <?= champ_csrf() ?>
        <?php foreach (['prenom' => 'given-name', 'nom' => 'family-name'] as $champ => $auto): ?>
            <label for="<?= $champ ?>"><?= e(t('champ.' . $champ)) ?></label>
            <input id="<?= $champ ?>" name="<?= $champ ?>" type="text" autocomplete="<?= $auto ?>" maxlength="100" required
                   value="<?= e($v[$champ] ?? '') ?>" <?= isset($erreurs[$champ]) ? 'aria-invalid="true"' : '' ?>>
            <?php if (isset($erreurs[$champ])): ?><p class="erreur-champ"><?= e($erreurs[$champ]) ?></p><?php endif; ?>
        <?php endforeach; ?>

        <label for="email"><?= e(t('champ.email')) ?></label>
        <input id="email" name="email" type="email" autocomplete="email" maxlength="190" required
               value="<?= e($v['email'] ?? '') ?>" <?= isset($erreurs['email']) ? 'aria-invalid="true"' : '' ?>>
        <?php if (isset($erreurs['email'])): ?><p class="erreur-champ"><?= e($erreurs['email']) ?></p><?php endif; ?>

        <label for="mot_de_passe"><?= e(t('champ.mot_de_passe')) ?></label>
        <input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="new-password" minlength="10" required
               <?= isset($erreurs['mot_de_passe']) ? 'aria-invalid="true"' : '' ?>>
        <p class="aide"><?= e(t('mdp.regle')) ?></p>
        <?php if (isset($erreurs['mot_de_passe'])): ?><p class="erreur-champ"><?= e($erreurs['mot_de_passe']) ?></p><?php endif; ?>

        <label for="mot_de_passe2"><?= e(t('champ.mot_de_passe2')) ?></label>
        <input id="mot_de_passe2" name="mot_de_passe2" type="password" autocomplete="new-password" required
               <?= isset($erreurs['mot_de_passe2']) ? 'aria-invalid="true"' : '' ?>>
        <?php if (isset($erreurs['mot_de_passe2'])): ?><p class="erreur-champ"><?= e($erreurs['mot_de_passe2']) ?></p><?php endif; ?>

        <button type="submit" class="bouton bouton-principal"><?= e(t('inscription.bouton')) ?></button>
    </form>

    <p class="liens-secondaires">
        <?= e(t('inscription.deja_compte')) ?>
        <a href="<?= e(url('utilisateurs', 'connexion')) ?>"><?= e(t('connexion.bouton')) ?></a>
    </p>
</section>
