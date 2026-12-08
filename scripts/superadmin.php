<?php
declare(strict_types=1);

// Donne (ou retire) le rôle de super-admin de la plateforme à un compte existant.
//   C:\xampp\php\php.exe scripts\superadmin.php --base=reel --email=moi@exemple.be
//   C:\xampp\php\php.exe scripts\superadmin.php --base=reel --email=moi@exemple.be --retirer

use Kipilo\Core\Audit;
use Kipilo\Core\Database;

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

$options = getopt('', ['base:', 'email:', 'retirer']);
$base = $options['base'] ?? '';
$email = normaliser_email((string) ($options['email'] ?? ''));
if (!in_array($base, ['test', 'reel'], true) || $email === '') {
    fwrite(STDERR, "Utilisation : superadmin.php --base=test|reel --email=adresse [--retirer]\n");
    exit(1);
}

Database::utiliserBase($base);
$id = Database::valeur('SELECT id FROM utilisateurs WHERE email = ?', [$email]);
if ($id === null) {
    fwrite(STDERR, "Aucun compte avec cette adresse. Inscrivez-vous d'abord sur le site.\n");
    exit(1);
}
$valeur = isset($options['retirer']) ? 0 : 1;
Database::requete('UPDATE utilisateurs SET super_admin = ?, updated_at = ? WHERE id = ?', [$valeur, maintenant(), (int) $id]);
Audit::journaliser($valeur ? 'superadmin.attribue' : 'superadmin.retire', 'utilisateurs', (int) $id, ['via' => 'script'], null, null);
echo ($valeur ? 'Super-admin attribue a ' : 'Super-admin retire a ') . $email . ' (base ' . Database::nomConnecte() . ")\n";
