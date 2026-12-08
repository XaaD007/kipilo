<?php
declare(strict_types=1);

namespace Kipilo\Core;

/** Levée quand l'utilisateur n'a pas le droit d'accéder à une page (réponse 403). */
final class AccesRefuse extends \RuntimeException
{
}
