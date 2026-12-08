<?php /** @var array $c @var array $v @var array $erreurs */ use Kipilo\Module\Membres\Cotisations; ?>
<h1><?= e(t('cotisations.paiement')) ?></h1>
<p class="sous-titre"><?= e(nom_personne($c)) ?> · <?= e(t('cotisations.exercice')) ?> <?= e($c['exercice']) ?></p>

<form method="post" action="<?= e(url('membres', 'paiement', ['id' => $c['id']])) ?>" class="formulaire carte carte-etroite" novalidate>
    <?php if ($erreurs !== []): ?><div class="message message-erreur" role="alert"><?= e(t('formulaire.erreurs')) ?></div><?php endif; ?>
    <?= champ_csrf() ?>
    <?php foreach (['montant_du' => 'cotisations.du', 'montant_paye' => 'cotisations.total_paye'] as $champ => $libelle): ?>
        <label for="<?= $champ ?>"><?= e(t($libelle)) ?></label>
        <input id="<?= $champ ?>" name="<?= $champ ?>" inputmode="decimal" class="champ-montant" value="<?= e($v[$champ] ?? '') ?>" <?= isset($erreurs[$champ]) ? 'aria-invalid="true"' : '' ?>>
        <?php if (isset($erreurs[$champ])): ?><p class="erreur-champ"><?= e($erreurs[$champ]) ?></p><?php endif; ?>
    <?php endforeach; ?>
    <p class="aide"><?= e(t('cotisations.aide_paiement')) ?></p>

    <label for="date_paiement"><?= e(t('cotisations.date_paiement')) ?></label>
    <input id="date_paiement" name="date_paiement" type="date" value="<?= e($v['date_paiement'] ?? '') ?>" <?= isset($erreurs['date_paiement']) ? 'aria-invalid="true"' : '' ?>>
    <?php if (isset($erreurs['date_paiement'])): ?><p class="erreur-champ"><?= e($erreurs['date_paiement']) ?></p><?php endif; ?>

    <label for="mode_paiement"><?= e(t('cotisations.mode')) ?></label>
    <select id="mode_paiement" name="mode_paiement">
        <?php foreach (Cotisations::MODES as $mode): ?>
            <option value="<?= e($mode) ?>" <?= ($v['mode_paiement'] ?? '') === $mode ? 'selected' : '' ?>><?= e(t('mode.' . $mode)) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($erreurs['mode_paiement'])): ?><p class="erreur-champ"><?= e($erreurs['mode_paiement']) ?></p><?php endif; ?>

    <label for="remarque"><?= e(t('cotisations.remarque')) ?></label>
    <input id="remarque" name="remarque" maxlength="255" value="<?= e($v['remarque'] ?? '') ?>">

    <div class="boutons">
        <button type="submit" class="bouton bouton-principal"><?= e(t('bouton.enregistrer')) ?></button>
        <a class="bouton" href="<?= e(url('membres', 'cotisations', ['exercice' => $c['exercice_id']])) ?>"><?= e(t('bouton.annuler')) ?></a>
    </div>
</form>
