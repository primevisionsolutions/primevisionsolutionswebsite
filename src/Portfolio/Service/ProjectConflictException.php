<?php

declare(strict_types=1);

namespace App\Portfolio\Service;

use RuntimeException;

/**
 * Signalée lorsqu'une réalisation a été modifiée entre-temps par un autre compte.
 */
final class ProjectConflictException extends RuntimeException
{
}
