<?php /** @var array $m @var ?string $erreur */ use Kipilo\Module\Membres\Membres; ?>
<h1><?= e(t('membres.sortie')) ?> – <?= e(nom_personne($m)) ?></h1>
<form method="post" action="<?= e(url('membres', 'sortie', ['id' => $m['id']])) ?>" class="formulaire carte carte-etroite">
    <?php if ($erreur): ?><div class="message message-erreur" role="alert"><?= e($erreur) ?></div><?php endif; ?>
    <?= champ_csrf() ?>
    <p class="aide"><?= e(t('membres.aide_sortie')) ?></p>
    <label for="motif_sortie"><?= e(t('membres.motif_sortie')) ?></label>
    <select id="motif_sortie" name="motif_sortie">
        <?php foreach (Membres::MOTIFS_SORTIE as $motif): ?><option value="<?= e($motif) ?>"><?= e(t('motif.' . $motif)) ?></option><?php endforeach; ?>
    </select>
    <label for="date_sortie"><?= e(t('membres.date_sortie')) ?></label>
    <input id="date_sortie" name="date_sortie" type="date" value="<?= e(date('Y-m-d')) ?>">
    <div class="boutons">
        <button type="submit" class="bouton bouton-principal"><?= e(t('bouton.enregistrer')) ?></button>
        <a class="bouton" href="<?= e(url('membres', 'fiche', ['id' => $m['id']])) ?>"><?= e(t('bouton.annuler')) ?></a>
    </div>
</form>
