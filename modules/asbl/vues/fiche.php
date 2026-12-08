<?php
/**
 * @var array $asbl @var array $exercices @var array $modules
 * @var bool $peutModifier @var bool $peutEquipe
 */
$aujourdhui = date('Y-m-d');
$adresse = trim(($asbl['siege_rue'] ?? '') . ', ' . ($asbl['siege_code_postal'] ?? '') . ' ' . ($asbl['siege_localite'] ?? ''), ', ');
?>
<h1><?= e($asbl['denomination']) ?></h1>

<div class="boutons">
    <?php if ($peutModifier): ?><a class="bouton bouton-principal" href="<?= e(url('asbl', 'modifier')) ?>"><?= e(t('asbl.modifier.titre')) ?></a><?php endif; ?>
    <?php if ($peutEquipe): ?><a class="bouton" href="<?= e(url('asbl', 'equipe')) ?>"><?= e(t('equipe.titre')) ?></a><?php endif; ?>
</div>

<section class="carte">
    <dl class="fiche">
        <dt><?= e(t('champ.numero_entreprise')) ?></dt><dd><?= e($asbl['numero_entreprise'] ?? '—') ?></dd>
        <dt><?= e(t('asbl.section.siege')) ?></dt><dd><?= e($adresse !== '' ? $adresse : '—') ?></dd>
        <dt><?= e(t('champ.email')) ?></dt><dd><?= e($asbl['email'] ?? '—') ?></dd>
        <dt><?= e(t('champ.iban')) ?></dt><dd><?= e($asbl['iban'] ? format_iban($asbl['iban']) : '—') ?></dd>
        <dt><?= e(t('asbl.section.tva')) ?></dt><dd><?= e(t('tva.' . $asbl['statut_tva'])) ?></dd>
        <dt><?= e(t('asbl.agreee_dons')) ?></dt><dd><?= e((int) $asbl['agreee_dons'] === 1 ? t('oui') : t('non')) ?></dd>
        <dt><?= e(t('asbl.section.exercice')) ?></dt>
        <dd><?= e(t('asbl.exercice_debut', ['jour' => $asbl['exercice_debut_jour'], 'mois' => mb_strtolower(t('mois.' . $asbl['exercice_debut_mois']))])) ?></dd>
    </dl>
</section>

<h2><?= e(t('asbl.exercices')) ?></h2>
<ul class="liste-simple">
    <?php foreach ($exercices as $ex): ?>
        <li>
            <strong><?= e($ex['libelle']) ?></strong> :
            <?= e(date_fr($ex['date_debut'])) ?> → <?= e(date_fr($ex['date_fin'])) ?>
            <?php if ($ex['date_debut'] <= $aujourdhui && $ex['date_fin'] >= $aujourdhui): ?>
                <span class="etiquette"><?= e(t('asbl.exercice_en_cours')) ?></span>
            <?php endif; ?>
            <?php if ((int) $ex['cloture'] === 1): ?><span class="etiquette"><?= e(t('asbl.exercice_cloture')) ?></span><?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>

<h2><?= e(t('asbl.offre')) ?></h2>
<section class="carte">
    <p><?= e(t('asbl.offre.gratuit')) ?></p>
    <ul class="liste-simple">
        <?php foreach ($modules as $module => $m): ?>
            <li>
                <strong><?= e(t('module.' . $module)) ?></strong> :
                <?php if (!$m['actif']): ?>
                    <?= e(t('asbl.offre.inactif')) ?>
                <?php elseif ($m['statut'] === 'essai'): ?>
                    <?= e(t('asbl.offre.essai', ['date' => date_fr($m['date_fin'])])) ?>
                <?php elseif ($m['date_fin'] !== null): ?>
                    <?= e(t('asbl.offre.payant_jusqua', ['date' => date_fr($m['date_fin'])])) ?>
                <?php else: ?>
                    <?= e(t('asbl.offre.payant')) ?>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="aide"><?= e(t('asbl.offre.paiement_bientot')) ?></p>
</section>
