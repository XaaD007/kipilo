<?php
declare(strict_types=1);

namespace Kipilo\Core;

/** Levée pour un module ou une action inconnus (réponse 404). */
final class PageIntrouvable extends \RuntimeException
{
}
