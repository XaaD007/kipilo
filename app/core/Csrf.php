<?php
declare(strict_types=1);

namespace Kipilo\Core;

/** Protection CSRF : un jeton par session, vérifié sur chaque requête POST. */
final class Csrf
{
    public static function jeton(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function valide(?string $jeton): bool
    {
        return is_string($jeton)
            && !empty($_SESSION['_csrf'])
            && hash_equals($_SESSION['_csrf'], $jeton);
    }

    public static function renouveler(): void
    {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
}
