<?php /** @var array $erreurs @var array $v @var array $m @var array $categories */ ?>
<h1><?= e(t('membres.modifier')) ?> – <?= e(nom_personne($m)) ?></h1>
<form method="post" action="<?= e(url('membres', 'modifier', ['id' => $m['id']])) ?>" class="formulaire carte" novalidate>
    <?php require __DIR__ . '/_personne.php'; ?>
    <div class="boutons">
        <button type="submit" class="bouton bouton-principal"><?= e(t('bouton.enregistrer')) ?></button>
        <a class="bouton" href="<?= e(url('membres', 'fiche', ['id' => $m['id']])) ?>"><?= e(t('bouton.annuler')) ?></a>
    </div>
</form>
