<?php /** @var array $erreurs @var array $v */ ?>
<h1><?= e(t('asbl.modifier.titre')) ?></h1>

<form method="post" action="<?= e(url('asbl', 'modifier')) ?>" class="formulaire carte" novalidate>
    <?php require __DIR__ . '/_formulaire.php'; ?>
    <div class="boutons">
        <button type="submit" class="bouton bouton-principal"><?= e(t('bouton.enregistrer')) ?></button>
        <a class="bouton" href="<?= e(url('asbl', 'fiche')) ?>"><?= e(t('bouton.annuler')) ?></a>
    </div>
</form>
