<?php
/**
 * @var array $exercice @var array $exercices @var array $operations @var array $comptes @var array $categories
 * @var array $filtres @var string $totalRecettes @var string $totalDepenses @var bool $peutModifier
 */
?>
<h1><?= e(t('compta.journal')) ?> <?= e($exercice['libelle']) ?></h1>
<?php require __DIR__ . '/_navigation.php'; ?>
<?php if ((int) $exercice['cloture'] === 1): ?><div class="message message-info"><?= e(t('compta.exercice_clos_info')) ?></div><?php endif; ?>

<form method="get" action="index.php" class="filtres">
    <input type="hidden" name="m" value="compta">
    <input type="hidden" name="a" value="journal">
    <select name="exercice" aria-label="<?= e(t('cotisations.exercice')) ?>">
        <?php foreach ($exercices as $ex): ?>
            <option value="<?= e($ex['id']) ?>" <?= (int) $ex['id'] === (int) $exercice['id'] ? 'selected' : '' ?>><?= e($ex['libelle']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="compte" aria-label="<?= e(t('compta.compte')) ?>">
        <option value=""><?= e(t('compta.tous_comptes')) ?></option>
        <?php foreach ($comptes as $c): ?><option value="<?= e($c['id']) ?>" <?= $filtres['compte'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['libelle']) ?></option><?php endforeach; ?>
    </select>
    <select name="sens" aria-label="<?= e(t('compta.sens')) ?>">
        <option value=""><?= e(t('compta.tous_sens')) ?></option>
        <?php foreach (['recette', 'depense', 'transfert'] as $s): ?><option value="<?= $s ?>" <?= $filtres['sens'] === $s ? 'selected' : '' ?>><?= e(t('sens.' . $s)) ?></option><?php endforeach; ?>
    </select>
    <select name="categorie" aria-label="<?= e(t('compta.categorie')) ?>">
        <option value=""><?= e(t('compta.toutes_categories')) ?></option>
        <?php foreach ($categories as $c): ?><option value="<?= e($c['id']) ?>" <?= $filtres['categorie'] === (int) $c['id'] ? 'selected' : '' ?>><?= e(t('sens.' . $c['sens'])) ?> – <?= e($c['libelle']) ?></option><?php endforeach; ?>
    </select>
    <input type="search" name="q" value="<?= e($filtres['q']) ?>" placeholder="<?= e(t('compta.rechercher')) ?>" aria-label="<?= e(t('compta.rechercher')) ?>">
    <button type="submit" class="bouton"><?= e(t('bouton.filtrer')) ?></button>
</form>

<div class="boutons">
    <?php if ($peutModifier): ?><a class="bouton bouton-principal" href="<?= e(url('compta', 'operation')) ?>"><?= e(t('compta.nouvelle_operation')) ?></a><?php endif; ?>
    <a class="bouton" href="<?= e(url('compta', 'journal_export', ['exercice' => $exercice['id']] + array_filter($filtres))) ?>"><?= e(t('bouton.exporter_csv')) ?></a>
</div>

<div class="chiffres">
    <div><span><?= e(t('compta.nb_operations')) ?></span><strong><?= count($operations) ?></strong></div>
    <div><span><?= e(t('compta.total_recettes')) ?></span><strong><?= e(montant($totalRecettes)) ?></strong></div>
    <div><span><?= e(t('compta.total_depenses')) ?></span><strong><?= e(montant($totalDepenses)) ?></strong></div>
</div>

<?php if ($operations === []): ?>
    <section class="carte"><p><?= e(t('compta.aucune_operation')) ?></p></section>
<?php else: ?>
    <div class="tableau-defilant">
        <table class="tableau">
            <thead><tr>
                <th><?= e(t('compta.piece')) ?></th><th><?= e(t('compta.date')) ?></th><th><?= e(t('compta.libelle')) ?></th>
                <th><?= e(t('compta.categorie')) ?></th><th><?= e(t('compta.compte')) ?></th>
                <th class="nombre"><?= e(t('sens.recette')) ?></th><th class="nombre"><?= e(t('sens.depense')) ?></th><th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($operations as $o): ?>
                <tr>
                    <td data-label="<?= e(t('compta.piece')) ?>"><?= e($o['numero_piece']) ?></td>
                    <td data-label="<?= e(t('compta.date')) ?>"><?= e(date_fr($o['date_operation'])) ?></td>
                    <td data-label="<?= e(t('compta.libelle')) ?>">
                        <strong><?= e($o['libelle']) ?></strong>
                        <?php if ($o['tiers']): ?><br><small><?= e($o['tiers']) ?></small><?php endif; ?>
                    </td>
                    <td data-label="<?= e(t('compta.categorie')) ?>"><?= e($o['categorie'] ?? t('compta.transfert')) ?></td>
                    <td data-label="<?= e(t('compta.compte')) ?>"><?= e($o['compte']) ?><?= $o['compte_destination'] ? ' → ' . e($o['compte_destination']) : '' ?></td>
                    <td data-label="<?= e(t('sens.recette')) ?>" class="nombre montant-recette"><?= $o['sens'] === 'recette' ? e(montant($o['montant'])) : ($o['sens'] === 'transfert' ? '⇄ ' . e(montant($o['montant'])) : '') ?></td>
                    <td data-label="<?= e(t('sens.depense')) ?>" class="nombre montant-depense"><?= $o['sens'] === 'depense' ? e(montant($o['montant'])) : '' ?></td>
                    <td>
                        <?php if ($peutModifier): ?>
                            <a class="bouton bouton-petit" href="<?= e(url('compta', 'operation', ['id' => $o['id']])) ?>"><?= e(t('bouton.modifier')) ?></a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
