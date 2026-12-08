<?php /** @var string $titre @var string $texte */ ?>
<section class="carte carte-etroite">
    <h1><?= e($titre) ?></h1>
    <p><?= e($texte) ?></p>
    <p><a class="bouton" href="<?= e(url('utilisateurs', 'connexion')) ?>"><?= e(t('connexion.retour')) ?></a></p>
</section>
