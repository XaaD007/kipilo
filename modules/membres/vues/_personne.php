<?php
/**
 * Champs d'une personne (physique ou morale) et de son adhésion.
 * @var array $erreurs @var array $v @var array $categories
 */
$err = static fn (string $c): string => isset($erreurs[$c]) ? '<p class="erreur-champ">' . e($erreurs[$c]) . '</p>' : '';
$inv = static fn (string $c): string => isset($erreurs[$c]) ? ' aria-invalid="true"' : '';
$morale = ($v['type'] ?? 'physique') === 'morale';
?>
<?php if (isset($erreurs['general'])): ?>
    <div class="message message-erreur" role="alert"><?= e($erreurs['general']) ?></div>
<?php elseif ($erreurs !== []): ?>
    <div class="message message-erreur" role="alert"><?= e(t('formulaire.erreurs')) ?></div>
<?php endif; ?>
<?= champ_csrf() ?>

<fieldset>
    <legend><?= e(t('membres.section.identite')) ?></legend>
    <div class="choix-type" data-bascule-type>
        <label class="choix-case"><input type="radio" name="type" value="physique" <?= !$morale ? 'checked' : '' ?>> <span><?= e(t('personne.physique')) ?></span></label>
        <label class="choix-case"><input type="radio" name="type" value="morale" <?= $morale ? 'checked' : '' ?>> <span><?= e(t('personne.morale')) ?></span></label>
    </div>

    <div data-type="physique">
        <div class="ligne-champs">
            <div>
                <label for="nom"><?= e(t('champ.nom')) ?> *</label>
                <input id="nom" name="nom" maxlength="100" autocomplete="off" value="<?= e($v['nom'] ?? '') ?>"<?= $inv('nom') ?>>
                <?= $err('nom') ?>
            </div>
            <div>
                <label for="prenom"><?= e(t('champ.prenom')) ?> *</label>
                <input id="prenom" name="prenom" maxlength="100" autocomplete="off" value="<?= e($v['prenom'] ?? '') ?>"<?= $inv('prenom') ?>>
                <?= $err('prenom') ?>
            </div>
        </div>
        <label for="date_naissance"><?= e(t('champ.date_naissance')) ?></label>
        <input id="date_naissance" name="date_naissance" type="date" value="<?= e($v['date_naissance'] ?? '') ?>"<?= $inv('date_naissance') ?>>
        <p class="aide"><?= e(t('personne.aide_naissance')) ?></p>
        <?= $err('date_naissance') ?>
    </div>

    <div data-type="morale">
        <label for="denomination"><?= e(t('champ.denomination')) ?> *</label>
        <input id="denomination" name="denomination" maxlength="200" value="<?= e($v['denomination'] ?? '') ?>"<?= $inv('denomination') ?>>
        <?= $err('denomination') ?>
        <label for="forme_legale"><?= e(t('champ.forme_legale')) ?></label>
        <input id="forme_legale" name="forme_legale" maxlength="50" placeholder="ASBL, SRL, SA…" value="<?= e($v['forme_legale'] ?? '') ?>">
    </div>
</fieldset>

<fieldset>
    <legend><?= e(t('membres.section.adresse')) ?></legend>
    <p class="aide"><?= e(t('personne.aide_adresse')) ?></p>
    <label for="rue"><?= e(t('champ.rue')) ?></label>
    <input id="rue" name="rue" maxlength="200" value="<?= e($v['rue'] ?? '') ?>">
    <div class="ligne-champs">
        <div>
            <label for="code_postal"><?= e(t('champ.code_postal')) ?></label>
            <input id="code_postal" name="code_postal" maxlength="10" inputmode="numeric" value="<?= e($v['code_postal'] ?? '') ?>"<?= $inv('code_postal') ?>>
            <?= $err('code_postal') ?>
        </div>
        <div class="champ-large">
            <label for="localite"><?= e(t('champ.localite')) ?></label>
            <input id="localite" name="localite" maxlength="100" value="<?= e($v['localite'] ?? '') ?>">
        </div>
        <div>
            <label for="pays"><?= e(t('champ.pays')) ?></label>
            <input id="pays" name="pays" maxlength="2" value="<?= e($v['pays'] ?? 'BE') ?>"<?= $inv('pays') ?>>
            <?= $err('pays') ?>
        </div>
    </div>
    <label for="email"><?= e(t('champ.email')) ?></label>
    <input id="email" name="email" type="email" maxlength="190" value="<?= e($v['email'] ?? '') ?>"<?= $inv('email') ?>>
    <?= $err('email') ?>
    <label for="telephone"><?= e(t('champ.telephone')) ?></label>
    <input id="telephone" name="telephone" type="tel" maxlength="30" value="<?= e($v['telephone'] ?? '') ?>">
</fieldset>

<fieldset>
    <legend><?= e(t('membres.section.adhesion')) ?></legend>
    <label for="categorie_id"><?= e(t('membres.categorie')) ?> *</label>
    <select id="categorie_id" name="categorie_id"<?= $inv('categorie_id') ?>>
        <?php foreach ($categories as $c): ?>
            <option value="<?= e($c['id']) ?>" <?= (int) ($v['categorie_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                <?= e($c['libelle']) ?><?= (int) $c['membre_effectif'] === 1 ? ' – ' . e(t('categories.effectif_court')) : '' ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?= $err('categorie_id') ?>
    <label for="date_admission"><?= e(t('membres.date_admission')) ?> *</label>
    <input id="date_admission" name="date_admission" type="date" value="<?= e($v['date_admission'] ?? '') ?>"<?= $inv('date_admission') ?>>
    <p class="aide"><?= e(t('membres.aide_admission')) ?></p>
    <?= $err('date_admission') ?>

    <label for="notes"><?= e(t('champ.notes')) ?></label>
    <textarea id="notes" name="notes" rows="2" maxlength="2000"><?= e($v['notes'] ?? '') ?></textarea>
</fieldset>
