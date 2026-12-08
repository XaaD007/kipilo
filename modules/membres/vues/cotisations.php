<?php
/**
 * @var array $exercice @var array $exercices @var array $categories @var array $tarifs
 * @var array $cotisations @var array $totaux @var string $statut @var array $erreursTarifs @var bool $peutModifier
 */
use Kipilo\Core\Montant;
use Kipilo\Module\Membres\Cotisations;
?>
<p><a href="<?= e(url('membres')) ?>">← <?= e(t('module.membres')) ?></a></p>
<h1><?= e(t('cotisations.titre')) ?> <?= e($exercice['libelle']) ?></h1>

<form method="get" action="index.php" class="filtres">
    <input type="hidden" name="m" value="membres">
    <input type="hidden" name="a" value="cotisations">
    <select name="exercice" aria-label="<?= e(t('cotisations.exercice')) ?>">
        <?php foreach ($exercices as $ex): ?>
            <option value="<?= e($ex['id']) ?>" <?= (int) $ex['id'] === (int) $exercice['id'] ? 'selected' : '' ?>>
                <?= e($ex['libelle']) ?> (<?= e(date_fr($ex['date_debut'])) ?> → <?= e(date_fr($ex['date_fin'])) ?>)
            </option>
        <?php endforeach; ?>
    </select>
    <select name="statut" aria-label="<?= e(t('cotisations.statut')) ?>">
        <option value=""><?= e(t('cotisations.tous_statuts')) ?></option>
        <?php foreach (['impaye', 'partiel', 'paye', 'exempte'] as $s): ?>
            <option value="<?= $s ?>" <?= $statut === $s ? 'selected' : '' ?>><?= e(t('statut.' . $s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="bouton"><?= e(t('bouton.afficher')) ?></button>
</form>

<div class="chiffres">
    <div><span><?= e(t('cotisations.du')) ?></span><strong><?= e(montant($totaux['du'])) ?></strong></div>
    <div><span><?= e(t('cotisations.paye')) ?></span><strong><?= e(montant($totaux['paye'])) ?></strong></div>
    <div><span><?= e(t('cotisations.reste')) ?></span><strong><?= e(montant($totaux['reste'])) ?></strong></div>
    <div><span><?= e(t('statut.impaye')) ?></span><strong><?= e($totaux['nb']['impaye'] + $totaux['nb']['partiel']) ?></strong></div>
</div>

<details class="carte" <?= $erreursTarifs !== [] || $tarifs === [] ? 'open' : '' ?>>
    <summary><strong><?= e(t('cotisations.tarifs')) ?></strong></summary>
    <?php if ($peutModifier): ?>
        <form method="post" action="<?= e(url('membres', 'tarifs')) ?>" class="formulaire">
            <?= champ_csrf() ?>
            <input type="hidden" name="exercice_id" value="<?= e($exercice['id']) ?>">
            <?php foreach ($categories as $c): if ((int) $c['actif'] !== 1 && !isset($tarifs[(int) $c['id']])) { continue; } ?>
                <label for="tarif-<?= e($c['id']) ?>"><?= e($c['libelle']) ?></label>
                <input id="tarif-<?= e($c['id']) ?>" name="tarif[<?= e($c['id']) ?>]" inputmode="decimal" class="champ-montant" placeholder="<?= e(t('cotisations.pas_de_tarif')) ?>"
                       value="<?= e(isset($tarifs[(int) $c['id']]) ? Montant::pourSaisie($tarifs[(int) $c['id']]) : '') ?>">
                <?php if (isset($erreursTarifs[(int) $c['id']])): ?><p class="erreur-champ"><?= e($erreursTarifs[(int) $c['id']]) ?></p><?php endif; ?>
            <?php endforeach; ?>
            <button type="submit" class="bouton"><?= e(t('cotisations.enregistrer_tarifs')) ?></button>
        </form>
        <form method="post" action="<?= e(url('membres', 'generer')) ?>" class="formulaire" data-confirmer="<?= e(t('cotisations.confirmer_generer')) ?>">
            <?= champ_csrf() ?>
            <input type="hidden" name="exercice_id" value="<?= e($exercice['id']) ?>">
            <p class="aide"><?= e(t('cotisations.aide_generer')) ?></p>
            <button type="submit" class="bouton bouton-principal"><?= e(t('cotisations.generer')) ?></button>
        </form>
    <?php else: ?>
        <ul class="liste-simple">
            <?php foreach ($categories as $c): ?>
                <li><?= e($c['libelle']) ?> : <?= e(isset($tarifs[(int) $c['id']]) ? montant($tarifs[(int) $c['id']]) : t('cotisations.pas_de_tarif')) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</details>

<p class="sous-titre">
    <?= e(t('cotisations.nb', ['n' => count($cotisations)])) ?> ·
    <a href="<?= e(url('membres', 'cotisations_export', ['exercice' => $exercice['id']])) ?>"><?= e(t('bouton.exporter_csv')) ?></a>
</p>

<?php if ($cotisations === []): ?>
    <section class="carte"><p><?= e(t('cotisations.aucune')) ?></p></section>
<?php else: ?>
    <div class="tableau-defilant">
        <table class="tableau">
            <thead><tr>
                <th><?= e(t('champ.nom')) ?></th><th><?= e(t('membres.categorie')) ?></th>
                <th><?= e(t('cotisations.du')) ?></th><th><?= e(t('cotisations.paye')) ?></th><th><?= e(t('cotisations.statut')) ?></th><th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($cotisations as $c): $s = Cotisations::statut($c['montant_du'], $c['montant_paye']); ?>
                <tr>
                    <td data-label="<?= e(t('champ.nom')) ?>"><a href="<?= e(url('membres', 'fiche', ['id' => $c['membre_id']])) ?>"><?= e(nom_personne($c)) ?></a></td>
                    <td data-label="<?= e(t('membres.categorie')) ?>"><?= e($c['categorie']) ?></td>
                    <td data-label="<?= e(t('cotisations.du')) ?>" class="nombre"><?= e(montant($c['montant_du'])) ?></td>
                    <td data-label="<?= e(t('cotisations.paye')) ?>" class="nombre">
                        <?= e(montant($c['montant_paye'])) ?>
                        <?php if ($c['date_paiement']): ?><br><small><?= e(date_fr($c['date_paiement'])) ?> · <?= e(t('mode.' . $c['mode_paiement'])) ?></small><?php endif; ?>
                    </td>
                    <td data-label="<?= e(t('cotisations.statut')) ?>"><span class="etiquette etiquette-<?= e($s) ?>"><?= e(t('statut.' . $s)) ?></span></td>
                    <td><?php if ($peutModifier): ?><a class="bouton bouton-petit" href="<?= e(url('membres', 'paiement', ['id' => $c['id']])) ?>"><?= e(t('cotisations.paiement')) ?></a><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
