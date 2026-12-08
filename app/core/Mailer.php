<?php
declare(strict_types=1);

namespace Kipilo\Core;

/**
 * Envoi d'e-mails.
 * Mode 'fichier' (local, tests) : le message est écrit dans storage/mails/, RIEN ne part.
 * L'envoi réel (production) sera ajouté plus tard, avec accord sur la bibliothèque.
 */
final class Mailer
{
    /** Dernier message « envoyé » (utile aux tests). */
    public static ?array $dernier = null;

    public static function envoyer(string $destinataire, string $sujet, string $texte): void
    {
        $mode = Config::get('mail.mode', 'fichier');
        if ($mode !== 'fichier') {
            throw new \RuntimeException("Mode d'envoi d'e-mail non disponible : $mode");
        }

        $dossier = (string) Config::get('mail.dossier', KIPILO_RACINE . '/storage/mails');
        if (!is_dir($dossier)) {
            mkdir($dossier, 0700, true);
        }
        $nom = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.eml';
        $contenu = 'To: ' . $destinataire . "\r\n"
            . 'Subject: =?UTF-8?B?' . base64_encode($sujet) . "?=\r\n"
            . 'Date: ' . date(DATE_RFC2822) . "\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n"
            . $texte . "\r\n";
        file_put_contents($dossier . '/' . $nom, $contenu);

        self::$dernier = ['a' => $destinataire, 'sujet' => $sujet, 'texte' => $texte, 'fichier' => $nom];
    }
}
