<?php
/**
 * @var array $comptes @var array $exercice @var array $exercices @var array $ouvertures
 * @var ?string $erreur @var bool $peutModifier
 */
use Kipilo\Core\Montant;
use Kipilo\Module\Compta\Compta;
?>
<h1><?= e(t('compta.comptes')) ?></h1>
<?php require __DIR__ . '/_navigation.php'; ?>
<p class="sous-titre"><?= e(t('compta.comptes_intro')) ?></p>
<?php if ($erreur): ?><div class="message message-erreur" role="alert"><?= e($erreur) ?></div><?php endif; ?>

<?php foreach ($comptes as $c): ?>
    <section class="carte <?= (int) $c['actif'] === 0 ? 'carte-inactive' : '' ?>">
        <?php if ($peutModifier): ?>
            <form method="post" action="<?= e(url('compta', 'comptes')) ?>" class="formulaire">
                <?= champ_csrf() ?>
                <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                <div class="ligne-champs">
                    <div class="champ-large">
                        <label for="libelle-<?= e($c['id']) ?>"><?= e(t('compta.nom_compte')) ?></label>
                        <input id="libelle-<?= e($c['id']) ?>" name="libelle" maxlength="100" value="<?= e($c['libelle']) ?>">
                    </div>
                    <div>
                        <label for="type-<?= e($c['id']) ?>"><?= e(t('compta.type_compte')) ?></label>
                        <select id="type-<?= e($c['id']) ?>" name="type">
                            <?php foreach (Compta::TYPES_COMPTE as $t): ?><option value="<?= $t ?>" <?= $c['type'] === $t ? 'selected' : '' ?>><?= e(t('compte.' . $t)) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <label for="iban-<?= e($c['id']) ?>"><?= e(t('champ.iban')) ?></label>
                <input id="iban-<?= e($c['id']) ?>" name="iban" value="<?= e($c['iban'] ? format_iban($c['iban']) : '') ?>">
                <label class="choix-case"><input type="checkbox" name="actif" value="1" <?= (int) $c['actif'] === 1 ? 'checked' : '' ?>> <span><?= e(t('compta.compte_actif')) ?></span></label>
                <button type="submit" class="bouton"><?= e(t('bouton.enregistrer')) ?></button>
            </form>
            <form method="post" action="<?= e(url('compta', 'solde')) ?>" class="formulaire-ligne">
                <?= champ_csrf() ?>
                <input type="hidden" name="compte_id" value="<?= e($c['id']) ?>">
                <input type="hidden" name="exercice_id" value="<?= e($exercice['id']) ?>">
                <label for="solde-<?= e($c['id']) ?>"><?= e(t('compta.solde_ouverture', ['exercice' => $exercice['libelle']])) ?></label>
                <input id="solde-<?= e($c['id']) ?>" name="montant" inputmode="decimal" class="champ-montant"
                       value="<?= e(Montant::pourSaisie($ouvertures[(int) $c['id']] ?? '0.00')) ?>" <?= (int) $exercice['cloture'] === 1 ? 'disabled' : '' ?>>
                <button type="submit" class="bouton bouton-petit" <?= (int) $exercice['cloture'] === 1 ? 'disabled' : '' ?>><?= e(t('bouton.enregistrer')) ?></button>
            </form>
        <?php else: ?>
            <strong><?= e($c['libelle']) ?></strong> (<?= e(t('compte.' . $c['type'])) ?>)
            <?= $c['iban'] ? ' · ' . e(format_iban($c['iban'])) : '' ?><br>
            <?= e(t('compta.solde_ouverture', ['exercice' => $exercice['libelle']])) ?> : <?= e(montant($ouvertures[(int) $c['id']] ?? '0.00')) ?>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<form method="get" action="index.php" class="filtres">
    <input type="hidden" name="m" value="compta"><input type="hidden" name="a" value="comptes">
    <label for="exercice"><?= e(t('compta.soldes_pour')) ?></label>
    <select id="exercice" name="exercice">
        <?php foreach ($exercices as $ex): ?><option value="<?= e($ex['id']) ?>" <?= (int) $ex['id'] === (int) $exercice['id'] ? 'selected' : '' ?>><?= e($ex['libelle']) ?></option><?php endforeach; ?>
    </select>
    <button type="submit" class="bouton"><?= e(t('bouton.afficher')) ?></button>
</form>
<p class="aide"><?= e(t('compta.aide_solde_ouverture')) ?></p>

<?php if ($peutModifier): ?>
    <h2><?= e(t('compta.ajouter_compte')) ?></h2>
    <form method="post" action="<?= e(url('compta', 'comptes')) ?>" class="formulaire carte">
        <?= champ_csrf() ?>
        <div class="ligne-champs">
            <div class="champ-large">
                <label for="libelle-nouveau"><?= e(t('compta.nom_compte')) ?></label>
                <input id="libelle-nouveau" name="libelle" maxlength="100" placeholder="<?= e(t('compta.exemple_compte')) ?>">
            </div>
            <div>
                <label for="type-nouveau"><?= e(t('compta.type_compte')) ?></label>
                <select id="type-nouveau" name="type">
                    <?php foreach (Compta::TYPES_COMPTE as $t): ?><option value="<?= $t ?>"><?= e(t('compte.' . $t)) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <label for="iban-nouveau"><?= e(t('champ.iban')) ?></label>
        <input id="iban-nouveau" name="iban" placeholder="BE68 5390 0754 7034">
        <button type="submit" class="bouton bouton-principal"><?= e(t('compta.ajouter_compte')) ?></button>
    </form>
<?php endif; ?>
