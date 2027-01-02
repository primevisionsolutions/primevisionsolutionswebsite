<?php

declare(strict_types=1);

namespace App\Shared\Security;

use RuntimeException;

/**
 * Adresse refusée avant toute connexion sortante : « adresse_privee » ou « injoignable ».
 */
final class UnsafeAddressException extends RuntimeException
{
    public function __construct(
        public readonly string $errorKey,
    ) {
        parent::__construct($errorKey);
    }
}
