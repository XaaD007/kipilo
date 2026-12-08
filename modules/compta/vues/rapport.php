<?php
/**
 * @var array $exercice @var array $exercices @var array $r @var array $asbl
 * @var bool $peutCloturer @var bool $peutRouvrir
 */
$clos = (int) $exercice['cloture'] === 1;
?>
<h1><?= e(t('compta.rapport')) ?></h1>
<?php require __DIR__ . '/_navigation.php'; ?>
<p class="sous-titre">
    <?= e($asbl['denomination']) ?> · <?= e(t('compta.exercice_du', ['exercice' => $exercice['libelle'], 'debut' => date_fr($exercice['date_debut']), 'fin' => date_fr($exercice['date_fin'])])) ?>
    <?php if ($clos): ?><span class="etiquette"><?= e(t('asbl.exercice_cloture')) ?></span><?php endif; ?>
</p>

<form method="get" action="index.php" class="filtres non-imprime">
    <input type="hidden" name="m" value="compta"><input type="hidden" name="a" value="rapport">
    <select name="exercice" aria-label="<?= e(t('cotisations.exercice')) ?>">
        <?php foreach ($exercices as $ex): ?><option value="<?= e($ex['id']) ?>" <?= (int) $ex['id'] === (int) $exercice['id'] ? 'selected' : '' ?>><?= e($ex['libelle']) ?></option><?php endforeach; ?>
    </select>
    <button type="submit" class="bouton"><?= e(t('bouton.afficher')) ?></button>
    <a class="bouton" href="<?= e(url('compta', 'rapport_export', ['exercice' => $exercice['id']])) ?>"><?= e(t('bouton.exporter_csv')) ?></a>
    <button type="button" class="bouton" data-imprimer><?= e(t('bouton.imprimer')) ?></button>
</form>

<div class="deux-colonnes">
    <?php foreach (['recettes' => 'total_recettes', 'depenses' => 'total_depenses'] as $cle => $total): ?>
        <section class="carte">
            <h2><?= e(t('sens.' . substr($cle, 0, -1) . 's')) ?></h2>
            <table class="tableau tableau-simple">
                <tbody>
                <?php foreach ($r[$cle] as $l): ?>
                    <tr><td><?= $l['code_mar'] ? '<small>' . e($l['code_mar']) . '</small> ' : '' ?><?= e($l['libelle']) ?></td><td class="nombre"><?= e(montant($l['total'])) ?></td></tr>
                <?php endforeach; ?>
                <?php if ($r[$cle] === []): ?><tr><td colspan="2"><?= e(t('compta.aucune_operation')) ?></td></tr><?php endif; ?>
                </tbody>
                <tfoot><tr><th><?= e(t('compta.' . $total)) ?></th><th class="nombre"><?= e(montant($r[$total])) ?></th></tr></tfoot>
            </table>
        </section>
    <?php endforeach; ?>
</div>

<div class="chiffres">
    <div><span><?= e(t('compta.resultat')) ?></span><strong class="<?= str_starts_with($r['resultat'], '-') ? 'negatif' : '' ?>"><?= e(montant($r['resultat'])) ?></strong></div>
    <div><span><?= e(t('compta.total_ouverture')) ?></span><strong><?= e(montant($r['total_ouverture'])) ?></strong></div>
    <div><span><?= e(t('compta.total_cloture')) ?></span><strong><?= e(montant($r['total_cloture'])) ?></strong></div>
</div>

<h2><?= e(t('compta.soldes_comptes')) ?></h2>
<div class="tableau-defilant">
    <table class="tableau">
        <thead><tr><th><?= e(t('compta.compte')) ?></th><th class="nombre"><?= e(t('compta.ouverture')) ?></th><th class="nombre"><?= e(t('compta.entrees')) ?></th><th class="nombre"><?= e(t('compta.sorties')) ?></th><th class="nombre"><?= e(t('compta.solde_fin')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($r['soldes'] as $s): ?>
            <tr>
                <td data-label="<?= e(t('compta.compte')) ?>"><?= e($s['compte']['libelle']) ?></td>
                <td data-label="<?= e(t('compta.ouverture')) ?>" class="nombre"><?= e(montant($s['ouverture'])) ?></td>
                <td data-label="<?= e(t('compta.entrees')) ?>" class="nombre"><?= e(montant($s['entrees'])) ?></td>
                <td data-label="<?= e(t('compta.sorties')) ?>" class="nombre"><?= e(montant($s['sorties'])) ?></td>
                <td data-label="<?= e(t('compta.solde_fin')) ?>" class="nombre"><strong><?= e(montant($s['solde'])) ?></strong></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="aide"><?= e(t('compta.aide_rapport')) ?></p>

<section class="carte non-imprime">
    <h2><?= e(t('compta.cloture')) ?></h2>
    <?php if (!$clos): ?>
        <p><?= e(t('compta.aide_cloture')) ?></p>
        <?php if ($peutCloturer): ?>
            <form method="post" action="<?= e(url('compta', 'cloturer')) ?>" data-confirmer="<?= e(t('compta.confirmer_cloture', ['exercice' => $exercice['libelle']])) ?>">
                <?= champ_csrf() ?>
                <input type="hidden" name="exercice_id" value="<?= e($exercice['id']) ?>">
                <button type="submit" class="bouton bouton-principal"><?= e(t('compta.cloturer', ['exercice' => $exercice['libelle']])) ?></button>
            </form>
        <?php endif; ?>
    <?php else: ?>
        <p><?= e(t('compta.exercice_clos_info')) ?></p>
        <?php if ($peutRouvrir): ?>
            <form method="post" action="<?= e(url('compta', 'rouvrir')) ?>" data-confirmer="<?= e(t('compta.confirmer_rouvrir')) ?>">
                <?= champ_csrf() ?>
                <input type="hidden" name="exercice_id" value="<?= e($exercice['id']) ?>">
                <button type="submit" class="bouton"><?= e(t('compta.rouvrir')) ?></button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</section>
