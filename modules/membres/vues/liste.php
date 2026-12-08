<?php
/**
 * @var array $membres @var array $categories @var array $filtres @var array $exercice
 * @var bool $peutModifier @var bool $peutCotisations
 */
use Kipilo\Module\Membres\Cotisations;
?>
<h1><?= e(t('module.membres')) ?></h1>

<div class="boutons">
    <?php if ($peutModifier): ?><a class="bouton bouton-principal" href="<?= e(url('membres', 'ajouter')) ?>"><?= e(t('membres.ajouter')) ?></a><?php endif; ?>
    <a class="bouton" href="<?= e(url('membres', 'registre')) ?>"><?= e(t('registre.titre')) ?></a>
    <?php if ($peutCotisations): ?><a class="bouton" href="<?= e(url('membres', 'cotisations')) ?>"><?= e(t('cotisations.titre')) ?></a><?php endif; ?>
    <a class="bouton" href="<?= e(url('membres', 'categories')) ?>"><?= e(t('categories.titre')) ?></a>
</div>

<form method="get" action="index.php" class="filtres">
    <input type="hidden" name="m" value="membres">
    <input type="search" name="q" value="<?= e($filtres['q']) ?>" placeholder="<?= e(t('membres.rechercher')) ?>" aria-label="<?= e(t('membres.rechercher')) ?>">
    <select name="statut" aria-label="<?= e(t('membres.statut')) ?>">
        <?php foreach (['actifs', 'anciens', 'tous'] as $s): ?>
            <option value="<?= $s ?>" <?= $filtres['statut'] === $s ? 'selected' : '' ?>><?= e(t('membres.filtre.' . $s)) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="categorie" aria-label="<?= e(t('membres.categorie')) ?>">
        <option value=""><?= e(t('membres.toutes_categories')) ?></option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= e($c['id']) ?>" <?= (int) $filtres['categorie'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['libelle']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="bouton"><?= e(t('bouton.filtrer')) ?></button>
</form>

<p class="sous-titre">
    <?= e(t('membres.nb', ['n' => count($membres)])) ?> ·
    <a href="<?= e(url('membres', 'export', ['statut' => $filtres['statut'], 'categorie' => $filtres['categorie'], 'q' => $filtres['q']])) ?>"><?= e(t('bouton.exporter_csv')) ?></a>
</p>

<?php if ($membres === []): ?>
    <section class="carte"><p><?= e(t('membres.aucun')) ?></p></section>
<?php else: ?>
    <div class="tableau-defilant">
        <table class="tableau">
            <thead><tr>
                <th><?= e(t('champ.nom')) ?></th><th><?= e(t('membres.categorie')) ?></th>
                <th><?= e(t('membres.date_admission')) ?></th><th><?= e(t('champ.localite')) ?></th>
                <?php if ($peutCotisations): ?><th><?= e(t('cotisations.cotisation_exercice', ['exercice' => $exercice['libelle']])) ?></th><?php endif; ?>
            </tr></thead>
            <tbody>
            <?php foreach ($membres as $m): ?>
                <tr class="<?= $m['date_sortie'] !== null && $m['date_sortie'] <= date('Y-m-d') ? 'ligne-suspendue' : '' ?>">
                    <td data-label="<?= e(t('champ.nom')) ?>"><a href="<?= e(url('membres', 'fiche', ['id' => $m['id']])) ?>"><strong><?= e(nom_personne($m)) ?></strong></a></td>
                    <td data-label="<?= e(t('membres.categorie')) ?>"><?= e($m['categorie']) ?></td>
                    <td data-label="<?= e(t('membres.date_admission')) ?>">
                        <?= e(date_fr($m['date_admission'])) ?>
                        <?php if ($m['date_sortie']): ?><br><small><?= e(t('membres.sorti_le', ['date' => date_fr($m['date_sortie'])])) ?></small><?php endif; ?>
                    </td>
                    <td data-label="<?= e(t('champ.localite')) ?>"><?= e($m['localite']) ?></td>
                    <?php if ($peutCotisations): ?>
                        <td data-label="<?= e(t('cotisations.cotisation_exercice', ['exercice' => $exercice['libelle']])) ?>">
                            <?php if ($m['cotisation_id'] === null): ?>
                                <span class="etiquette">—</span>
                            <?php else: $s = Cotisations::statut($m['montant_du'], $m['montant_paye']); ?>
                                <span class="etiquette etiquette-<?= e($s) ?>"><?= e(t('statut.' . $s)) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
