<?php
declare(strict_types=1);

namespace Kipilo\Core;

/** Journal « qui a fait quoi, quand, sur quelle ASBL ». */
final class Audit
{
    public static function journaliser(
        string $action,
        ?string $table = null,
        ?int $cibleId = null,
        array $details = [],
        ?int $asblId = null,
        ?int $utilisateurId = null
    ): void {
        $asblId ??= isset($_SESSION['asbl_id']) ? (int) $_SESSION['asbl_id'] : null;
        $utilisateurId ??= isset($_SESSION['utilisateur_id']) ? (int) $_SESSION['utilisateur_id'] : null;
        Database::requete(
            'INSERT INTO journal_audit (asbl_id, utilisateur_id, action, table_cible, cible_id, details, ip, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $asblId,
                $utilisateurId,
                $action,
                $table,
                $cibleId,
                $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE),
                ip_client(),
                maintenant(),
            ]
        );
    }
}
