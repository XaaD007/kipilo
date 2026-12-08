<?php
/**
 * Mise en page commune.
 * @var string $contenu  HTML de la vue (déjà échappé par la vue)
 * @var string $titre
 * @var ?array $utilisateur
 * @var ?array $asbl     ASBL active (avec le rôle)
 * @var array  $messages messages flash
 */
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre !== '' ? $titre . ' – Kipilo' : 'Kipilo') ?></title>
    <link rel="icon" href="favicon.ico">
    <link rel="stylesheet" href="assets/css/kipilo.css">
    <script src="assets/js/kipilo.js" defer></script>
</head>
<body>
<header class="entete">
    <a class="entete-logo" href="<?= e(url('accueil')) ?>">
        <img src="assets/img/kipilo-logo-blanc.svg" alt="Kipilo" width="120" height="36">
    </a>
    <?php if ($utilisateur): ?>
        <button class="entete-menu-bouton" type="button" aria-expanded="false" aria-controls="menu-principal">
            <span class="sr-only"><?= e(t('menu.ouvrir')) ?></span>☰
        </button>
        <nav id="menu-principal" class="menu">
            <?php if ($asbl): ?>
                <a class="menu-asbl" href="<?= e(url('asbl', 'choisir')) ?>" title="<?= e(t('menu.changer_asbl')) ?>">
                    <?= e($asbl['denomination']) ?> <small>(<?= e(t('role.' . $asbl['role'])) ?>)</small>
                </a>
            <?php endif; ?>
            <a href="<?= e(url('accueil')) ?>"><?= e(t('menu.accueil')) ?></a>
            <?php if ($asbl): ?>
                <a href="<?= e(url('membres')) ?>"><?= e(t('module.membres')) ?></a>
                <?php if (\Kipilo\Core\Modules::actif((int) $asbl['id'], 'compta')): ?>
                    <a href="<?= e(url('compta')) ?>"><?= e(t('module.compta')) ?></a>
                <?php endif; ?>
                <?php if (\Kipilo\Core\Droits::peut('import.membres') || \Kipilo\Core\Droits::peut('import.operations')): ?>
                    <a href="<?= e(url('import')) ?>"><?= e(t('module.import')) ?></a>
                <?php endif; ?>
                <a href="<?= e(url('asbl', 'fiche')) ?>"><?= e(t('asbl.fiche.titre')) ?></a>
            <?php endif; ?>
            <?php if ((int) $utilisateur['super_admin'] === 1): ?>
                <a href="<?= e(url('superadmin')) ?>"><?= e(t('menu.superadmin')) ?></a>
            <?php endif; ?>
            <form method="post" action="<?= e(url('utilisateurs', 'deconnexion')) ?>" class="menu-deconnexion">
                <?= champ_csrf() ?>
                <button type="submit" class="lien"><?= e(t('menu.deconnexion')) ?></button>
            </form>
        </nav>
    <?php endif; ?>
</header>

<main class="contenu">
    <?php foreach ($messages as $m): ?>
        <div class="message message-<?= e($m['type']) ?>" role="status"><?= e($m['message']) ?></div>
    <?php endforeach; ?>
    <?= $contenu ?>
</main>

<footer class="pied">
    <?php if (\Kipilo\Core\Config::estLocal()): ?>
        <span class="badge-local"><?= e(t('pied.local', ['base' => \Kipilo\Core\Database::base()])) ?></span>
    <?php endif; ?>
    Kipilo
</footer>
</body>
</html>
