<?php

declare(strict_types=1);

namespace App\ClientLogo\Service;

use RuntimeException;

/**
 * Signalée lorsqu'un logo client a été modifié entre-temps par un autre compte.
 */
final class ClientLogoConflictException extends RuntimeException
{
}
