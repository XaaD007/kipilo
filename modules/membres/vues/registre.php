<?php /** @var array $membres @var ?string $date @var array $asbl */ ?>
<h1><?= e(t('registre.titre')) ?></h1>
<p class="sous-titre"><?= e($asbl['denomination']) ?><?= $asbl['numero_entreprise'] ? ' · ' . e($asbl['numero_entreprise']) : '' ?></p>

<section class="carte non-imprime">
    <p class="aide"><?= e(t('registre.rappel')) ?></p>
    <form method="get" action="index.php" class="filtres">
        <input type="hidden" name="m" value="membres">
        <input type="hidden" name="a" value="registre">
        <label for="date"><?= e(t('registre.a_la_date')) ?></label>
        <input id="date" name="date" type="date" value="<?= e($date ?? date('Y-m-d')) ?>">
        <button type="submit" class="bouton"><?= e(t('bouton.afficher')) ?></button>
        <a class="bouton" href="<?= e(url('membres', 'registre', ['vue' => 'historique'])) ?>"><?= e(t('registre.historique')) ?></a>
    </form>
    <div class="boutons">
        <a class="bouton" href="<?= e(url('membres', 'registre_export', $date === null ? ['vue' => 'historique'] : ['date' => $date])) ?>"><?= e(t('bouton.exporter_csv')) ?></a>
        <button type="button" class="bouton" data-imprimer><?= e(t('bouton.imprimer')) ?></button>
    </div>
</section>

<h2><?= e($date === null ? t('registre.titre_historique') : t('registre.titre_date', ['date' => date_fr($date)])) ?> (<?= count($membres) ?>)</h2>

<?php if ($membres === []): ?>
    <p><?= e(t('registre.vide')) ?></p>
<?php else: ?>
    <div class="tableau-defilant">
        <table class="tableau tableau-registre">
            <thead><tr>
                <th><?= e(t('registre.col.nom')) ?></th><th><?= e(t('registre.col.adresse')) ?></th>
                <th><?= e(t('membres.date_admission')) ?></th><th><?= e(t('membres.date_sortie')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($membres as $m):
                $adresse = trim(($m['rue'] ?? '') . ', ' . ($m['code_postal'] ?? '') . ' ' . ($m['localite'] ?? '') . ($m['pays'] !== 'BE' ? ', ' . $m['pays'] : ''), ', '); ?>
                <tr>
                    <td data-label="<?= e(t('registre.col.nom')) ?>"><strong><?= e(nom_personne($m)) ?></strong></td>
                    <td data-label="<?= e(t('registre.col.adresse')) ?>">
                        <?= $adresse !== '' ? e($adresse) : '<span class="alerte">' . e(t('registre.adresse_manquante')) . '</span>' ?>
                    </td>
                    <td data-label="<?= e(t('membres.date_admission')) ?>">
                        <?= e(date_fr($m['date_admission'])) ?>
                        <br><small><?= e(t('registre.inscrit_le', ['date' => date_fr($m['admission_inscrite_le'])])) ?></small>
                    </td>
                    <td data-label="<?= e(t('membres.date_sortie')) ?>">
                        <?php if ($m['date_sortie']): ?>
                            <?= e(date_fr($m['date_sortie'])) ?> – <?= e(t('motif.' . $m['motif_sortie'])) ?>
                            <br><small><?= e(t('registre.inscrit_le', ['date' => date_fr($m['sortie_inscrite_le'])])) ?></small>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
