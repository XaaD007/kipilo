<?php /** @var array $import @var array $lignes @var ?string $statut */ ?>
<p><a href="<?= e(url('import')) ?>">← <?= e(t('module.import')) ?></a></p>
<h1><?= e($import['statut'] === 'valide' ? t('import.resultat') : t('import.apercu')) ?></h1>
<p class="sous-titre"><?= e($import['nom_fichier']) ?> · <?= e(t('import.type.' . $import['type'])) ?> · <span class="etiquette"><?= e(t('import.statut.' . $import['statut'])) ?></span></p>

<div class="chiffres">
    <div><span><?= e(t('import.statut_ligne.nouveau')) ?></span><strong><?= e($import['nb_nouveaux']) ?></strong></div>
    <div><span><?= e(t('import.statut_ligne.doublon')) ?></span><strong><?= e($import['nb_doublons']) ?></strong></div>
    <div><span><?= e(t('import.statut_ligne.erreur')) ?></span><strong class="<?= (int) $import['nb_erreurs'] > 0 ? 'negatif' : '' ?>"><?= e($import['nb_erreurs']) ?></strong></div>
    <div><span><?= e(t('import.lignes')) ?></span><strong><?= e($import['nb_lignes']) ?></strong></div>
</div>

<?php if ($import['statut'] === 'apercu'): ?>
    <section class="carte carte-invitation">
        <p><?= e(t('import.aide_validation', ['n' => $import['nb_nouveaux']])) ?></p>
        <div class="boutons">
            <form method="post" action="<?= e(url('import', 'valider')) ?>" data-confirmer="<?= e(t('import.confirmer_valider', ['n' => $import['nb_nouveaux']])) ?>">
                <?= champ_csrf() ?><input type="hidden" name="id" value="<?= e($import['id']) ?>">
                <button type="submit" class="bouton bouton-principal" <?= (int) $import['nb_nouveaux'] === 0 ? 'disabled' : '' ?>><?= e(t('import.valider', ['n' => $import['nb_nouveaux']])) ?></button>
            </form>
            <a class="bouton" href="<?= e(url('import', 'correspondances', ['id' => $import['id']])) ?>"><?= e(t('import.modifier_correspondances')) ?></a>
            <form method="post" action="<?= e(url('import', 'annuler')) ?>" data-confirmer="<?= e(t('import.confirmer_annuler')) ?>">
                <?= champ_csrf() ?><input type="hidden" name="id" value="<?= e($import['id']) ?>">
                <button type="submit" class="bouton bouton-danger"><?= e(t('import.annuler')) ?></button>
            </form>
        </div>
    </section>

    <form method="get" action="index.php" class="filtres">
        <input type="hidden" name="m" value="import"><input type="hidden" name="a" value="apercu"><input type="hidden" name="id" value="<?= e($import['id']) ?>">
        <select name="statut" aria-label="<?= e(t('cotisations.statut')) ?>">
            <option value=""><?= e(t('import.toutes_lignes')) ?></option>
            <?php foreach (['nouveau', 'doublon', 'erreur'] as $s): ?><option value="<?= $s ?>" <?= $statut === $s ? 'selected' : '' ?>><?= e(t('import.statut_ligne.' . $s)) ?></option><?php endforeach; ?>
        </select>
        <button type="submit" class="bouton"><?= e(t('bouton.filtrer')) ?></button>
    </form>

    <div class="tableau-defilant">
        <table class="tableau">
            <thead><tr><th><?= e(t('import.ligne')) ?></th><th><?= e(t('import.contenu')) ?></th><th><?= e(t('cotisations.statut')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($lignes as $l): $d = $l['donnees']; ?>
                <tr>
                    <td data-label="<?= e(t('import.ligne')) ?>"><?= e($l['numero_ligne']) ?></td>
                    <td data-label="<?= e(t('import.contenu')) ?>">
                        <?php if ($import['type'] === 'membres'): ?>
                            <strong><?= e(nom_personne($d)) ?: '—' ?></strong>
                            <?php if (!empty($d['email'])): ?><br><small><?= e($d['email']) ?></small><?php endif; ?>
                            <?php if (!empty($d['localite'])): ?><small> · <?= e($d['localite']) ?></small><?php endif; ?>
                            <?php if (!empty($d['date_admission'])): ?><br><small><?= e(t('membres.date_admission')) ?> : <?= e(date_fr($d['date_admission'])) ?></small><?php endif; ?>
                        <?php else: ?>
                            <?= e(date_fr($d['date_operation'] ?? '')) ?> ·
                            <strong class="montant-<?= e($d['sens'] ?? '') ?>"><?= ($d['sens'] ?? '') === 'depense' ? '−' : '+' ?> <?= e(($d['montant'] ?? '') !== '' ? montant($d['montant']) : '?') ?></strong>
                            <br><?= e($d['libelle'] ?? '') ?><?= !empty($d['tiers']) ? ' · ' . e($d['tiers']) : '' ?>
                        <?php endif; ?>
                    </td>
                    <td data-label="<?= e(t('cotisations.statut')) ?>">
                        <span class="etiquette etiquette-<?= e(['nouveau' => 'paye', 'doublon' => 'exempte', 'erreur' => 'impaye'][$l['statut']] ?? 'exempte') ?>"><?= e(t('import.statut_ligne.' . $l['statut'])) ?></span>
                        <?php if ($l['message']): ?><br><small><?= e($l['message']) ?></small><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (count($lignes) >= 300): ?><p class="aide"><?= e(t('import.limite_affichage')) ?></p><?php endif; ?>
<?php else: ?>
    <p><?= e($import['statut'] === 'valide' ? t('import.termine', ['date' => date_fr($import['valide_le'])]) : t('import.annule')) ?></p>
    <div class="boutons">
        <a class="bouton bouton-principal" href="<?= e(url($import['type'] === 'membres' ? 'membres' : 'compta', $import['type'] === 'membres' ? 'index' : 'journal')) ?>"><?= e(t('import.voir_resultat')) ?></a>
        <a class="bouton" href="<?= e(url('import')) ?>"><?= e(t('module.import')) ?></a>
    </div>
<?php endif; ?>
