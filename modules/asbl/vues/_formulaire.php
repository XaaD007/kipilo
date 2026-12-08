<?php
/**
 * Champs de la fiche ASBL (création et modification).
 * @var array $erreurs @var array $v
 */
$err = static function (string $champ) use ($erreurs): string {
    return isset($erreurs[$champ]) ? '<p class="erreur-champ">' . e($erreurs[$champ]) . '</p>' : '';
};
$inv = static fn (string $champ): string => isset($erreurs[$champ]) ? ' aria-invalid="true"' : '';
?>
<?php if (isset($erreurs['general'])): ?>
    <div class="message message-erreur" role="alert"><?= e($erreurs['general']) ?></div>
<?php elseif ($erreurs !== []): ?>
    <div class="message message-erreur" role="alert"><?= e(t('formulaire.erreurs')) ?></div>
<?php endif; ?>

<?= champ_csrf() ?>

<fieldset>
    <legend><?= e(t('asbl.section.identite')) ?></legend>
    <label for="denomination"><?= e(t('champ.denomination')) ?> *</label>
    <input id="denomination" name="denomination" maxlength="200" required value="<?= e($v['denomination'] ?? '') ?>"<?= $inv('denomination') ?>>
    <?= $err('denomination') ?>

    <label for="numero_entreprise"><?= e(t('champ.numero_entreprise')) ?></label>
    <input id="numero_entreprise" name="numero_entreprise" inputmode="numeric" placeholder="0123.456.749"
           value="<?= e($v['numero_entreprise'] ?? '') ?>"<?= $inv('numero_entreprise') ?>>
    <p class="aide"><?= e(t('asbl.aide.bce')) ?></p>
    <?= $err('numero_entreprise') ?>
</fieldset>

<fieldset>
    <legend><?= e(t('asbl.section.siege')) ?></legend>
    <label for="siege_rue"><?= e(t('champ.rue')) ?></label>
    <input id="siege_rue" name="siege_rue" maxlength="200" autocomplete="street-address" value="<?= e($v['siege_rue'] ?? '') ?>">

    <div class="ligne-champs">
        <div>
            <label for="siege_code_postal"><?= e(t('champ.code_postal')) ?></label>
            <input id="siege_code_postal" name="siege_code_postal" inputmode="numeric" maxlength="4" autocomplete="postal-code"
                   value="<?= e($v['siege_code_postal'] ?? '') ?>"<?= $inv('siege_code_postal') ?>>
            <?= $err('siege_code_postal') ?>
        </div>
        <div class="champ-large">
            <label for="siege_localite"><?= e(t('champ.localite')) ?></label>
            <input id="siege_localite" name="siege_localite" maxlength="100" value="<?= e($v['siege_localite'] ?? '') ?>">
        </div>
    </div>
</fieldset>

<fieldset>
    <legend><?= e(t('asbl.section.contact')) ?></legend>
    <label for="email"><?= e(t('champ.email')) ?></label>
    <input id="email" name="email" type="email" maxlength="190" value="<?= e($v['email'] ?? '') ?>"<?= $inv('email') ?>>
    <?= $err('email') ?>

    <label for="iban"><?= e(t('champ.iban')) ?></label>
    <input id="iban" name="iban" placeholder="BE68 5390 0754 7034" value="<?= e(isset($v['iban']) ? format_iban((string) $v['iban']) : '') ?>"<?= $inv('iban') ?>>
    <?= $err('iban') ?>
</fieldset>

<fieldset>
    <legend><?= e(t('asbl.section.tva')) ?></legend>
    <?php foreach (\Kipilo\Module\Asbl\Asbls::STATUTS_TVA as $statut): ?>
        <label class="choix-radio">
            <input type="radio" name="statut_tva" value="<?= e($statut) ?>" <?= ($v['statut_tva'] ?? '') === $statut ? 'checked' : '' ?>>
            <span><strong><?= e(t('tva.' . $statut)) ?></strong><br><small><?= e(t('tva.' . $statut . '.aide')) ?></small></span>
        </label>
    <?php endforeach; ?>
    <?= $err('statut_tva') ?>

    <label class="choix-case">
        <input type="checkbox" name="agreee_dons" value="1" <?= !empty($v['agreee_dons']) ? 'checked' : '' ?>>
        <span><?= e(t('asbl.agreee_dons')) ?><br><small><?= e(t('asbl.aide.agreee_dons')) ?></small></span>
    </label>
</fieldset>

<fieldset>
    <legend><?= e(t('asbl.section.exercice')) ?></legend>
    <p class="aide"><?= e(t('asbl.aide.exercice')) ?></p>
    <div class="ligne-champs">
        <div>
            <label for="exercice_debut_jour"><?= e(t('champ.jour')) ?></label>
            <select id="exercice_debut_jour" name="exercice_debut_jour"<?= $inv('exercice_debut') ?>>
                <?php for ($j = 1; $j <= 31; $j++): ?>
                    <option value="<?= $j ?>" <?= (int) ($v['exercice_debut_jour'] ?? 1) === $j ? 'selected' : '' ?>><?= $j ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="champ-large">
            <label for="exercice_debut_mois"><?= e(t('champ.mois')) ?></label>
            <select id="exercice_debut_mois" name="exercice_debut_mois"<?= $inv('exercice_debut') ?>>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= (int) ($v['exercice_debut_mois'] ?? 1) === $m ? 'selected' : '' ?>><?= e(t('mois.' . $m)) ?></option>
                <?php endfor; ?>
            </select>
        </div>
    </div>
    <?= $err('exercice_debut') ?>
</fieldset>
