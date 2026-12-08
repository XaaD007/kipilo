<?php
/**
 * @var array $exercice @var array $soldes @var array $rapport @var array $dernieres
 * @var bool $aDesComptes @var bool $peutModifier
 */
?>
<h1><?= e(t('module.compta')) ?></h1>
<?php require __DIR__ . '/_navigation.php'; ?>
<p class="sous-titre"><?= e(t('compta.exercice_du', ['exercice' => $exercice['libelle'], 'debut' => date_fr($exercice['date_debut']), 'fin' => date_fr($exercice['date_fin'])])) ?></p>

<?php if (!$aDesComptes): ?>
    <section class="carte carte-invitation">
        <h2><?= e(t('compta.demarrer.titre')) ?></h2>
        <p><?= e(t('compta.demarrer.texte')) ?></p>
        <a class="bouton bouton-principal" href="<?= e(url('compta', 'comptes')) ?>"><?= e(t('compta.comptes')) ?></a>
    </section>
<?php else: ?>
    <?php if ($peutModifier): ?>
        <div class="boutons">
            <a class="bouton bouton-principal" href="<?= e(url('compta', 'operation', ['sens' => 'depense'])) ?>">− <?= e(t('compta.nouvelle_depense')) ?></a>
            <a class="bouton bouton-principal" href="<?= e(url('compta', 'operation', ['sens' => 'recette'])) ?>">+ <?= e(t('compta.nouvelle_recette')) ?></a>
        </div>
    <?php endif; ?>

    <h2><?= e(t('compta.soldes_aujourdhui')) ?></h2>
    <div class="chiffres">
        <?php foreach ($soldes as $s): ?>
            <div><span><?= e($s['compte']['libelle']) ?></span><strong class="<?= str_starts_with($s['solde'], '-') ? 'negatif' : '' ?>"><?= e(montant($s['solde'])) ?></strong></div>
        <?php endforeach; ?>
    </div>

    <h2><?= e(t('compta.exercice_en_cours')) ?></h2>
    <div class="chiffres">
        <div><span><?= e(t('compta.total_recettes')) ?></span><strong><?= e(montant($rapport['total_recettes'])) ?></strong></div>
        <div><span><?= e(t('compta.total_depenses')) ?></span><strong><?= e(montant($rapport['total_depenses'])) ?></strong></div>
        <div><span><?= e(t('compta.resultat')) ?></span><strong class="<?= str_starts_with($rapport['resultat'], '-') ? 'negatif' : '' ?>"><?= e(montant($rapport['resultat'])) ?></strong></div>
    </div>

    <h2><?= e(t('compta.dernieres')) ?></h2>
    <?php if ($dernieres === []): ?>
        <p><?= e(t('compta.aucune_operation')) ?></p>
    <?php else: ?>
        <ul class="liste-simple">
            <?php foreach ($dernieres as $o): ?>
                <li>
                    <?= e(date_fr($o['date_operation'])) ?> · <strong><?= e($o['libelle']) ?></strong>
                    <span class="montant-<?= e($o['sens']) ?>"><?= $o['sens'] === 'depense' ? '−' : ($o['sens'] === 'recette' ? '+' : '⇄') ?> <?= e(montant($o['montant'])) ?></span>
                    <br><small><?= e($o['categorie'] ?? t('compta.transfert')) ?> · <?= e($o['compte']) ?><?= $o['compte_destination'] ? ' → ' . e($o['compte_destination']) : '' ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
        <p><a href="<?= e(url('compta', 'journal')) ?>"><?= e(t('compta.voir_journal')) ?></a></p>
    <?php endif; ?>
<?php endif; ?>
