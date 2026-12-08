<?php
/** @var int $statut @var string $message */
?>
<section class="carte carte-etroite">
    <h1><?= e(t('erreur.titre')) ?> <small>(<?= e($statut) ?>)</small></h1>
    <p><?= e($message) ?></p>
    <p><a class="bouton" href="<?= e(url('accueil')) ?>"><?= e(t('erreur.retour')) ?></a></p>
</section>
