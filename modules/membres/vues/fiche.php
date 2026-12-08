<?php
/**
 * @var array $m @var array $adhesions @var bool $aUneAdhesionActive @var ?array $cotisations
 * @var array $exercices @var array $categories @var bool $peutModifier @var bool $peutCotisations
 */
use Kipilo\Module\Membres\Cotisations;

$adresse = trim(($m['rue'] ?? '') . ', ' . ($m['code_postal'] ?? '') . ' ' . ($m['localite'] ?? ''), ', ');
$sorti = $m['date_sortie'] !== null;
?>
<p><a href="<?= e(url('membres')) ?>">← <?= e(t('module.membres')) ?></a></p>
<h1><?= e(nom_personne($m)) ?></h1>
<p class="sous-titre">
    <?= e($m['categorie']) ?> ·
    <?= e($sorti ? t('membres.sorti_le', ['date' => date_fr($m['date_sortie'])]) : t('membres.membre_depuis', ['date' => date_fr($m['date_admission'])])) ?>
</p>

<?php if ($peutModifier): ?>
    <div class="boutons">
        <a class="bouton bouton-principal" href="<?= e(url('membres', 'modifier', ['id' => $m['id']])) ?>"><?= e(t('bouton.modifier')) ?></a>
        <?php if (!$sorti): ?>
            <a class="bouton bouton-danger" href="<?= e(url('membres', 'sortie', ['id' => $m['id']])) ?>"><?= e(t('membres.sortie')) ?></a>
        <?php else: ?>
            <form method="post" action="<?= e(url('membres', 'annuler_sortie', ['id' => $m['id']])) ?>" data-confirmer="<?= e(t('membres.confirmer_annuler_sortie')) ?>">
                <?= champ_csrf() ?>
                <button type="submit" class="bouton"><?= e(t('membres.annuler_sortie')) ?></button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>

<section class="carte">
    <dl class="fiche">
        <dt><?= e(t('membres.section.adresse')) ?></dt><dd><?= e($adresse !== '' ? $adresse . ($m['pays'] !== 'BE' ? ' (' . $m['pays'] . ')' : '') : '—') ?></dd>
        <dt><?= e(t('champ.email')) ?></dt><dd><?= $m['email'] ? '<a href="mailto:' . e($m['email']) . '">' . e($m['email']) . '</a>' : '—' ?></dd>
        <dt><?= e(t('champ.telephone')) ?></dt><dd><?= $m['telephone'] ? '<a href="tel:' . e($m['telephone']) . '">' . e($m['telephone']) . '</a>' : '—' ?></dd>
        <?php if ($m['type'] === 'physique'): ?>
            <dt><?= e(t('champ.date_naissance')) ?></dt><dd><?= e($m['date_naissance'] ? date_fr($m['date_naissance']) : '—') ?></dd>
        <?php endif; ?>
        <?php if ($m['notes']): ?><dt><?= e(t('champ.notes')) ?></dt><dd><?= nl2br(e($m['notes'])) ?></dd><?php endif; ?>
    </dl>
</section>

<h2><?= e(t('membres.historique')) ?></h2>
<ul class="liste-simple">
    <?php foreach ($adhesions as $a): ?>
        <li>
            <?php if ((int) $a['id'] !== (int) $m['id']): ?><a href="<?= e(url('membres', 'fiche', ['id' => $a['id']])) ?>"><?php endif; ?>
            <strong><?= e($a['categorie']) ?></strong>
            <?php if ((int) $a['id'] !== (int) $m['id']): ?></a><?php endif; ?>
            : <?= e(t('membres.admis_le', ['date' => date_fr($a['date_admission']), 'inscrit' => date_fr($a['admission_inscrite_le'])])) ?>
            <?php if ($a['date_sortie']): ?>
                <br><?= e(t('membres.sortie_detail', ['date' => date_fr($a['date_sortie']), 'motif' => t('motif.' . $a['motif_sortie']), 'inscrit' => date_fr($a['sortie_inscrite_le'])])) ?>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>

<?php if ($peutModifier && $sorti && !$aUneAdhesionActive): ?>
    <h2><?= e(t('membres.readhesion')) ?></h2>
    <form method="post" action="<?= e(url('membres', 'readhesion', ['id' => $m['id']])) ?>" class="formulaire carte">
        <?= champ_csrf() ?>
        <div class="ligne-champs">
            <div>
                <label for="categorie_id"><?= e(t('membres.categorie')) ?></label>
                <select id="categorie_id" name="categorie_id">
                    <?php foreach ($categories as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['libelle']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="date_admission"><?= e(t('membres.date_admission')) ?></label>
                <input id="date_admission" name="date_admission" type="date" value="<?= e(date('Y-m-d')) ?>">
            </div>
        </div>
        <button type="submit" class="bouton bouton-principal"><?= e(t('membres.readhesion_bouton')) ?></button>
    </form>
<?php endif; ?>

<?php if ($cotisations !== null): ?>
    <h2><?= e(t('cotisations.titre')) ?></h2>
    <?php if ($cotisations === []): ?>
        <p><?= e(t('cotisations.aucune_membre')) ?></p>
    <?php else: ?>
        <ul class="liste-simple">
            <?php foreach ($cotisations as $c): $s = Cotisations::statut($c['montant_du'], $c['montant_paye']); ?>
                <li>
                    <strong><?= e($c['exercice']) ?></strong> :
                    <?= e(montant($c['montant_paye'])) ?> / <?= e(montant($c['montant_du'])) ?>
                    <span class="etiquette etiquette-<?= e($s) ?>"><?= e(t('statut.' . $s)) ?></span>
                    <?php if ($peutCotisations): ?>
                        <a href="<?= e(url('membres', 'paiement', ['id' => $c['id']])) ?>"><?= e(t('cotisations.paiement')) ?></a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if ($peutCotisations): ?>
        <form method="post" action="<?= e(url('membres', 'cotisation_ajouter', ['id' => $m['id']])) ?>" class="formulaire-ligne carte">
            <?= champ_csrf() ?>
            <select name="exercice_id" aria-label="<?= e(t('cotisations.exercice')) ?>">
                <?php foreach ($exercices as $ex): ?><option value="<?= e($ex['id']) ?>"><?= e($ex['libelle']) ?></option><?php endforeach; ?>
            </select>
            <input name="montant" inputmode="decimal" placeholder="0,00" aria-label="<?= e(t('cotisations.du')) ?>" class="champ-montant">
            <button type="submit" class="bouton bouton-petit"><?= e(t('cotisations.ajouter')) ?></button>
        </form>
    <?php endif; ?>
<?php endif; ?>
