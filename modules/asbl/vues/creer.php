<?php /** @var array $erreurs @var array $v */ ?>
<h1><?= e(t('asbl.creer.titre')) ?></h1>
<p class="sous-titre"><?= e(t('asbl.creer.intro', ['jours' => \Kipilo\Core\Modules::ESSAI_JOURS])) ?></p>

<form method="post" action="<?= e(url('asbl', 'creer')) ?>" class="formulaire carte" novalidate>
    <?php require __DIR__ . '/_formulaire.php'; ?>
    <button type="submit" class="bouton bouton-principal"><?= e(t('asbl.creer.bouton')) ?></button>
</form>
