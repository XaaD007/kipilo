<?php
/**
 * @var array $import @var array $corr @var array $exemples @var array $modeles
 * @var array $categoriesMembres @var array $comptes @var array $categoriesCompta
 */
use Kipilo\Module\Import\Imports;

$colonnes = (array) ($corr['colonnes'] ?? []);
$options = (array) ($corr['options'] ?? []);
?>
<p><a href="<?= e(url('import')) ?>">← <?= e(t('module.import')) ?></a></p>
<h1><?= e(t('import.correspondances')) ?></h1>
<p class="sous-titre">
    <?= e($import['nom_fichier']) ?> · <?= e(t('import.type.' . $import['type'])) ?> ·
    <?= e(t('import.lignes_lues', ['n' => $import['nb_lignes'], 'encodage' => $import['encodage'], 'separateur' => $import['separateur'] === "\t" ? 'tabulation' : $import['separateur']])) ?>
</p>

<?php if ($modeles !== []): ?>
    <form method="get" action="index.php" class="filtres">
        <input type="hidden" name="m" value="import"><input type="hidden" name="a" value="correspondances"><input type="hidden" name="id" value="<?= e($import['id']) ?>">
        <label for="modele"><?= e(t('import.utiliser_modele')) ?></label>
        <select id="modele" name="modele">
            <?php foreach ($modeles as $m): ?><option value="<?= e($m['id']) ?>"><?= e($m['nom']) ?><?= $m['asbl_id'] === null ? ' (' . e(t('import.modele_commun')) . ')' : '' ?></option><?php endforeach; ?>
        </select>
        <button type="submit" class="bouton"><?= e(t('import.appliquer')) ?></button>
    </form>
<?php endif; ?>

<h2><?= e(t('import.extrait')) ?></h2>
<div class="tableau-defilant tableau-large">
    <table class="tableau tableau-simple tableau-extrait">
        <thead><tr><?php foreach ($import['entetes'] as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($exemples as $l): ?>
            <tr><?php foreach ($l['brut'] as $c): ?><td><?= e(mb_strimwidth((string) $c, 0, 40, '…')) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<form method="post" action="<?= e(url('import', 'correspondances', ['id' => $import['id']])) ?>" class="formulaire carte">
    <?= champ_csrf() ?>
    <h2><?= e(t('import.quelle_colonne')) ?></h2>
    <p class="aide"><?= e(t('import.aide_correspondances')) ?></p>
    <?php foreach (array_keys(Imports::CHAMPS[$import['type']]) as $champ): ?>
        <label for="col-<?= e($champ) ?>"><?= e(t('import.champ.' . $champ)) ?></label>
        <select id="col-<?= e($champ) ?>" name="colonnes[<?= e($champ) ?>]">
            <option value=""><?= e(t('import.ne_pas_importer')) ?></option>
            <?php foreach ($import['entetes'] as $i => $h): ?>
                <option value="<?= $i ?>" <?= isset($colonnes[$champ]) && (string) $colonnes[$champ] === (string) $i ? 'selected' : '' ?>><?= e($h) ?></option>
            <?php endforeach; ?>
        </select>
    <?php endforeach; ?>

    <h2><?= e(t('import.options')) ?></h2>
    <?php if ($import['type'] === 'membres'): ?>
        <label for="opt-categorie"><?= e(t('import.categorie_defaut')) ?></label>
        <select id="opt-categorie" name="options[categorie_id]">
            <option value=""><?= e(t('import.aucune')) ?></option>
            <?php foreach ($categoriesMembres as $c): ?>
                <option value="<?= e($c['id']) ?>" <?= (int) ($options['categorie_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['libelle']) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="opt-date"><?= e(t('import.date_admission_defaut')) ?></label>
        <input id="opt-date" name="options[date_admission]" type="date" value="<?= e($options['date_admission'] ?? '') ?>">
        <p class="aide"><?= e(t('import.aide_defauts_membres')) ?></p>
    <?php else: ?>
        <label for="opt-compte"><?= e(t('import.compte')) ?> *</label>
        <select id="opt-compte" name="options[compte_id]">
            <?php foreach ($comptes as $c): ?>
                <option value="<?= e($c['id']) ?>" <?= (int) ($options['compte_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['libelle']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($comptes === []): ?><p class="erreur-champ"><?= e(t('import.erreur.compte')) ?></p><?php endif; ?>
        <?php foreach (['recette', 'depense'] as $sens): ?>
            <label for="opt-cat-<?= $sens ?>"><?= e(t('import.categorie_defaut_' . $sens)) ?></label>
            <select id="opt-cat-<?= $sens ?>" name="options[categorie_<?= $sens ?>]">
                <option value=""><?= e(t('import.aucune')) ?></option>
                <?php foreach ($categoriesCompta as $c): if ($c['sens'] !== $sens) { continue; } ?>
                    <option value="<?= e($c['id']) ?>" <?= (int) ($options['categorie_' . $sens] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endforeach; ?>
        <p class="aide"><?= e(t('import.aide_defauts_operations')) ?></p>
    <?php endif; ?>

    <label class="choix-case"><input type="checkbox" name="memoriser" value="1"> <span><?= e(t('import.memoriser')) ?></span></label>
    <input name="nom_modele" maxlength="100" placeholder="<?= e(t('import.nom_modele')) ?>" aria-label="<?= e(t('import.nom_modele')) ?>">

    <div class="boutons">
        <button type="submit" class="bouton bouton-principal"><?= e(t('import.analyser')) ?></button>
    </div>
</form>

<form method="post" action="<?= e(url('import', 'annuler')) ?>" data-confirmer="<?= e(t('import.confirmer_annuler')) ?>">
    <?= champ_csrf() ?><input type="hidden" name="id" value="<?= e($import['id']) ?>">
    <button type="submit" class="bouton bouton-danger"><?= e(t('import.annuler')) ?></button>
</form>
