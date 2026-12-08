<?php
declare(strict_types=1);

namespace Kipilo\Core;

final class Vue
{
    /**
     * Affiche une vue de module dans la mise en page commune.
     * $vue = 'utilisateurs/connexion' -> modules/utilisateurs/vues/connexion.php
     */
    public static function afficher(string $vue, array $donnees = [], string $titre = '', int $statut = 200): void
    {
        if (!preg_match('#^[a-z_]+/[a-z_]+$#', $vue)) {
            throw new \InvalidArgumentException("Nom de vue invalide : $vue");
        }
        [$module, $fichier] = explode('/', $vue);
        $contenu = self::rendre(KIPILO_RACINE . "/modules/$module/vues/$fichier.php", $donnees);

        http_response_code($statut);
        echo self::rendre(KIPILO_RACINE . '/app/layout/page.php', [
            'contenu'     => $contenu,
            'titre'       => $titre,
            'utilisateur' => Auth::utilisateur(),
            'asbl'        => Droits::asblActive(),
            'messages'    => flashs(),
        ]);
    }

    /** Page d'erreur simple (403, 404, 500…). */
    public static function erreur(int $statut, string $message): void
    {
        http_response_code($statut);
        echo self::rendre(KIPILO_RACINE . '/app/layout/page.php', [
            'contenu'     => self::rendre(KIPILO_RACINE . '/app/layout/erreur.php', ['statut' => $statut, 'message' => $message]),
            'titre'       => t('erreur.titre'),
            'utilisateur' => Auth::utilisateur(),
            'asbl'        => Droits::asblActive(),
            'messages'    => flashs(),
        ]);
    }

    public static function rendre(string $fichier, array $donnees): string
    {
        extract($donnees, EXTR_SKIP);
        ob_start();
        require $fichier;
        return (string) ob_get_clean();
    }
}
