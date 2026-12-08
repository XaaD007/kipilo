<?php /** @var array $erreurs @var array $v @var array $categories */ ?>
<h1><?= e(t('membres.ajouter')) ?></h1>
<form method="post" action="<?= e(url('membres', 'ajouter')) ?>" class="formulaire carte" novalidate>
    <?php require __DIR__ . '/_personne.php'; ?>
    <div class="boutons">
        <button type="submit" class="bouton bouton-principal"><?= e(t('bouton.enregistrer')) ?></button>
        <a class="bouton" href="<?= e(url('membres')) ?>"><?= e(t('bouton.annuler')) ?></a>
    </div>
</form>
