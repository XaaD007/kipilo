<?php
/**
 * @var array $equipe @var array $invitations @var int $moiId
 * @var array $erreurs @var array $v
 */
use Kipilo\Core\Droits;
?>
<h1><?= e(t('equipe.titre')) ?></h1>
<p class="sous-titre"><?= e(t('equipe.intro')) ?></p>

<div class="tableau-defilant">
    <table class="tableau">
        <thead><tr><th><?= e(t('champ.nom')) ?></th><th><?= e(t('champ.email')) ?></th><th><?= e(t('equipe.role')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($equipe as $m): ?>
            <tr>
                <td data-label="<?= e(t('champ.nom')) ?>">
                    <?= e($m['prenom'] . ' ' . $m['nom']) ?>
                    <?php if ((int) $m['id'] === (int) $moiId): ?><span class="etiquette"><?= e(t('equipe.vous')) ?></span><?php endif; ?>
                </td>
                <td data-label="<?= e(t('champ.email')) ?>"><?= e($m['email']) ?></td>
                <td data-label="<?= e(t('equipe.role')) ?>">
                    <form method="post" action="<?= e(url('asbl', 'role')) ?>" class="formulaire-ligne">
                        <?= champ_csrf() ?>
                        <input type="hidden" name="utilisateur_id" value="<?= e($m['id']) ?>">
                        <select name="role" aria-label="<?= e(t('equipe.role')) ?>">
                            <?php foreach (Droits::ROLES as $r): ?>
                                <option value="<?= e($r) ?>" <?= $m['role'] === $r ? 'selected' : '' ?>><?= e(t('role.' . $r)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="bouton bouton-petit"><?= e(t('bouton.modifier')) ?></button>
                    </form>
                </td>
                <td>
                    <form method="post" action="<?= e(url('asbl', 'retirer')) ?>"
                          data-confirmer="<?= e(t((int) $m['id'] === (int) $moiId ? 'equipe.confirmer_quitter' : 'equipe.confirmer_retirer')) ?>">
                        <?= champ_csrf() ?>
                        <input type="hidden" name="utilisateur_id" value="<?= e($m['id']) ?>">
                        <button type="submit" class="bouton bouton-petit bouton-danger">
                            <?= e(t((int) $m['id'] === (int) $moiId ? 'equipe.quitter' : 'equipe.retirer')) ?>
                        </button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<h2><?= e(t('equipe.inviter')) ?></h2>
<form method="post" action="<?= e(url('asbl', 'inviter')) ?>" class="formulaire carte" novalidate>
    <?= champ_csrf() ?>
    <label for="email"><?= e(t('champ.email')) ?></label>
    <input id="email" name="email" type="email" required value="<?= e($v['email'] ?? '') ?>" <?= isset($erreurs['email']) ? 'aria-invalid="true"' : '' ?>>
    <?php if (isset($erreurs['email'])): ?><p class="erreur-champ"><?= e($erreurs['email']) ?></p><?php endif; ?>

    <label for="role"><?= e(t('equipe.role')) ?></label>
    <select id="role" name="role">
        <?php foreach (Droits::ROLES as $r): ?>
            <option value="<?= e($r) ?>" <?= ($v['role'] ?? 'lecteur') === $r ? 'selected' : '' ?>><?= e(t('role.' . $r)) ?> – <?= e(t('role.' . $r . '.aide')) ?></option>
        <?php endforeach; ?>
    </select>
    <p class="aide"><?= e(t('equipe.aide_invitation')) ?></p>
    <button type="submit" class="bouton bouton-principal"><?= e(t('equipe.inviter_bouton')) ?></button>
</form>

<?php if ($invitations !== []): ?>
    <h2><?= e(t('equipe.invitations')) ?></h2>
    <ul class="liste-simple">
        <?php foreach ($invitations as $i): ?>
            <li>
                <?= e($i['email']) ?> – <?= e(t('role.' . $i['role'])) ?>
                <small>(<?= e(t('equipe.expire', ['date' => date_fr(substr($i['expire_le'], 0, 10))])) ?>)</small>
                <form method="post" action="<?= e(url('asbl', 'annuler_invitation')) ?>" class="en-ligne">
                    <?= champ_csrf() ?>
                    <input type="hidden" name="invitation_id" value="<?= e($i['id']) ?>">
                    <button type="submit" class="lien-texte"><?= e(t('bouton.annuler')) ?></button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
