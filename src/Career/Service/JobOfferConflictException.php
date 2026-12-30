<?php

declare(strict_types=1);

namespace App\Career\Service;

use RuntimeException;

/**
 * Signalée lorsqu'une offre d'emploi a été modifiée entre-temps par un autre compte.
 */
final class JobOfferConflictException extends RuntimeException
{
}
