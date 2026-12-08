<?php
/**
 * @var array $erreurs @var array $v @var ?array $operation @var array $comptes @var array $categories
 */
$err = static fn (string $c): string => isset($erreurs[$c]) ? '<p class="erreur-champ">' . e($erreurs[$c]) . '</p>' : '';
$inv = static fn (string $c): string => isset($erreurs[$c]) ? ' aria-invalid="true"' : '';
$sens = (string) ($v['sens'] ?? 'depense');
?>
<h1><?= e($operation ? t('compta.modifier_operation') . ' n° ' . $operation['numero_piece'] : t('compta.nouvelle_operation')) ?></h1>
<?php require __DIR__ . '/_navigation.php'; ?>

<form method="post" action="<?= e(url('compta', 'operation')) ?>" class="formulaire carte carte-etroite" novalidate data-operation>
    <?php if (isset($erreurs['general'])): ?>
        <div class="message message-erreur" role="alert"><?= e($erreurs['general']) ?></div>
    <?php elseif ($erreurs !== []): ?>
        <div class="message message-erreur" role="alert"><?= e(t('formulaire.erreurs')) ?></div>
    <?php endif; ?>
    <?= champ_csrf() ?>
    <?php if ($operation): ?><input type="hidden" name="id" value="<?= e($operation['id']) ?>"><?php endif; ?>

    <div class="choix-type">
        <?php foreach (['depense', 'recette', 'transfert'] as $s): ?>
            <label class="choix-case"><input type="radio" name="sens" value="<?= $s ?>" <?= $sens === $s ? 'checked' : '' ?>> <span><?= e(t('sens.' . $s)) ?></span></label>
        <?php endforeach; ?>
    </div>
    <?= $err('sens') ?>

    <label for="date_operation"><?= e(t('compta.date')) ?></label>
    <input id="date_operation" name="date_operation" type="date" value="<?= e($v['date_operation'] ?? '') ?>"<?= $inv('date_operation') ?>>
    <?= $err('date_operation') ?>

    <label for="montant"><?= e(t('compta.montant')) ?></label>
    <input id="montant" name="montant" inputmode="decimal" class="champ-montant" placeholder="0,00" value="<?= e($v['montant_saisie'] ?? '') ?>"<?= $inv('montant') ?>>
    <?= $err('montant') ?>

    <label for="compte_id" data-libelle-compte data-texte-transfert="<?= e(t('compta.compte_depart')) ?>" data-texte-normal="<?= e(t('compta.compte')) ?>"><?= e(t('compta.compte')) ?></label>
    <select id="compte_id" name="compte_id"<?= $inv('compte_id') ?>>
        <?php foreach ($comptes as $c): if ((int) $c['actif'] !== 1 && (int) ($v['compte_id'] ?? 0) !== (int) $c['id']) { continue; } ?>
            <option value="<?= e($c['id']) ?>" <?= (int) ($v['compte_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['libelle']) ?></option>
        <?php endforeach; ?>
    </select>
    <?= $err('compte_id') ?>

    <div data-sens-zone="transfert">
        <label for="compte_destination_id"><?= e(t('compta.compte_arrivee')) ?></label>
        <select id="compte_destination_id" name="compte_destination_id"<?= $inv('compte_destination_id') ?>>
            <option value=""></option>
            <?php foreach ($comptes as $c): if ((int) $c['actif'] !== 1) { continue; } ?>
                <option value="<?= e($c['id']) ?>" <?= (int) ($v['compte_destination_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['libelle']) ?></option>
            <?php endforeach; ?>
        </select>
        <?= $err('compte_destination_id') ?>
    </div>

    <div data-sens-zone="recette depense">
        <label for="categorie_id"><?= e(t('compta.categorie')) ?></label>
        <select id="categorie_id" name="categorie_id"<?= $inv('categorie_id') ?>>
            <option value=""></option>
            <?php foreach (['recette', 'depense'] as $s): ?>
                <optgroup label="<?= e(t('sens.' . $s)) ?>" data-sens="<?= $s ?>">
                    <?php foreach ($categories as $c): if ($c['sens'] !== $s || ((int) $c['actif'] !== 1 && (int) ($v['categorie_id'] ?? 0) !== (int) $c['id'])) { continue; } ?>
                        <option value="<?= e($c['id']) ?>" <?= (int) ($v['categorie_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                            <?= e($c['libelle']) ?><?= $c['code_mar'] ? ' (' . e($c['code_mar']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </optgroup>
            <?php endforeach; ?>
        </select>
        <?= $err('categorie_id') ?>
    </div>

    <label for="libelle"><?= e(t('compta.libelle')) ?></label>
    <input id="libelle" name="libelle" maxlength="255" placeholder="<?= e(t('compta.exemple_libelle')) ?>" value="<?= e($v['libelle'] ?? '') ?>"<?= $inv('libelle') ?>>
    <?= $err('libelle') ?>

    <label for="tiers"><?= e(t('compta.tiers')) ?></label>
    <input id="tiers" name="tiers" maxlength="200" placeholder="<?= e(t('compta.exemple_tiers')) ?>" value="<?= e($v['tiers'] ?? '') ?>">

    <label for="reference_banque"><?= e(t('compta.reference')) ?></label>
    <input id="reference_banque" name="reference_banque" maxlength="100" value="<?= e($v['reference_banque'] ?? '') ?>">
    <p class="aide"><?= e(t('compta.aide_reference')) ?></p>

    <div class="boutons">
        <button type="submit" class="bouton bouton-principal"><?= e(t('bouton.enregistrer')) ?></button>
        <?php if (!$operation): ?>
            <button type="submit" name="suite" value="nouvelle" class="bouton"><?= e(t('compta.enregistrer_et_nouvelle')) ?></button>
        <?php endif; ?>
        <a class="bouton" href="<?= e(url('compta', 'journal')) ?>"><?= e(t('bouton.annuler')) ?></a>
    </div>
</form>

<?php if ($operation): ?>
    <form method="post" action="<?= e(url('compta', 'supprimer')) ?>" class="carte-etroite" data-confirmer="<?= e(t('compta.confirmer_supprimer')) ?>">
        <?= champ_csrf() ?>
        <input type="hidden" name="id" value="<?= e($operation['id']) ?>">
        <button type="submit" class="bouton bouton-danger"><?= e(t('compta.supprimer_operation')) ?></button>
    </form>
<?php endif; ?>
