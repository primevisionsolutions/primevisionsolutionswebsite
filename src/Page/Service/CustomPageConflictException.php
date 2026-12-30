<?php

declare(strict_types=1);

namespace App\Page\Service;

use RuntimeException;

/**
 * Signalée lorsqu'une page ajoutée a été modifiée entre-temps par un autre compte.
 */
final class CustomPageConflictException extends RuntimeException
{
}
