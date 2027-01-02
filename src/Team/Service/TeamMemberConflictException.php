<?php

declare(strict_types=1);

namespace App\Team\Service;

use RuntimeException;

/**
 * Signalée lorsqu'une fiche de l'équipe a été modifiée entre-temps par un autre compte.
 */
final class TeamMemberConflictException extends RuntimeException
{
}
