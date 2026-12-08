<?php /** @var array $imports @var bool $peutMembres @var bool $peutOperations @var ?string $erreur */ ?>
<h1><?= e(t('module.import')) ?></h1>
<p class="sous-titre"><?= e(t('import.intro')) ?></p>
<?php if ($erreur): ?><div class="message message-erreur" role="alert"><?= e($erreur) ?></div><?php endif; ?>

<form method="post" action="<?= e(url('import', 'envoyer')) ?>" enctype="multipart/form-data" class="formulaire carte carte-etroite">
    <?= champ_csrf() ?>
    <fieldset>
        <legend><?= e(t('import.quoi')) ?></legend>
        <?php if ($peutMembres): ?>
            <label class="choix-radio"><input type="radio" name="type" value="membres" checked>
                <span><strong><?= e(t('import.type.membres')) ?></strong><br><small><?= e(t('import.type.membres.aide')) ?></small></span></label>
        <?php endif; ?>
        <?php if ($peutOperations): ?>
            <label class="choix-radio"><input type="radio" name="type" value="operations" <?= !$peutMembres ? 'checked' : '' ?>>
                <span><strong><?= e(t('import.type.operations')) ?></strong><br><small><?= e(t('import.type.operations.aide')) ?></small></span></label>
        <?php endif; ?>
    </fieldset>
    <label for="fichier"><?= e(t('import.fichier')) ?></label>
    <input id="fichier" name="fichier" type="file" accept=".csv,.txt,text/csv" required>
    <p class="aide"><?= e(t('import.aide_fichier')) ?></p>
    <button type="submit" class="bouton bouton-principal"><?= e(t('import.envoyer')) ?></button>
</form>

<h2><?= e(t('import.historique')) ?></h2>
<?php if ($imports === []): ?>
    <p><?= e(t('import.aucun')) ?></p>
<?php else: ?>
    <ul class="liste-simple">
        <?php foreach ($imports as $i): ?>
            <li>
                <a href="<?= e(url('import', $i['statut'] === 'apercu' ? 'correspondances' : 'apercu', ['id' => $i['id']])) ?>"><strong><?= e($i['nom_fichier']) ?></strong></a>
                · <?= e(t('import.type.' . $i['type'])) ?> · <span class="etiquette"><?= e(t('import.statut.' . $i['statut'])) ?></span>
                <br><small><?= e(date_fr($i['created_at'])) ?> · <?= e(trim(($i['prenom'] ?? '') . ' ' . ($i['nom'] ?? ''))) ?> ·
                    <?= e(t('import.resume', ['lignes' => $i['nb_lignes'], 'nouveaux' => $i['nb_nouveaux'], 'doublons' => $i['nb_doublons'], 'erreurs' => $i['nb_erreurs']])) ?></small>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
