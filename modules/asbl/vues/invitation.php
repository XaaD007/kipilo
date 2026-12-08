<?php /** @var ?array $invitation @var string $jeton @var ?array $utilisateur */ ?>
<section class="carte carte-etroite">
    <h1><?= e(t('invitation.titre')) ?></h1>
    <?php if ($invitation === null): ?>
        <div class="message message-erreur" role="alert"><?= e(t('invitation.invalide')) ?></div>
    <?php else: ?>
        <p><?= e(t('invitation.texte', ['asbl' => $invitation['denomination'], 'role' => t('role.' . $invitation['role'])])) ?></p>

        <?php if ($utilisateur === null): ?>
            <p><?= e(t('invitation.connectez_vous', ['email' => $invitation['email']])) ?></p>
            <div class="boutons">
                <a class="bouton bouton-principal" href="<?= e(url('utilisateurs', 'connexion')) ?>"><?= e(t('connexion.bouton')) ?></a>
                <a class="bouton" href="<?= e(url('utilisateurs', 'inscription')) ?>"><?= e(t('inscription.titre')) ?></a>
            </div>
        <?php elseif (normaliser_email($utilisateur['email']) !== $invitation['email']): ?>
            <div class="message message-erreur" role="alert"><?= e(t('invitation.autre_adresse')) ?></div>
        <?php else: ?>
            <form method="post" action="<?= e(url('asbl', 'invitation')) ?>" class="formulaire">
                <?= champ_csrf() ?>
                <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
                <button type="submit" class="bouton bouton-principal"><?= e(t('invitation.accepter')) ?></button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</section>
