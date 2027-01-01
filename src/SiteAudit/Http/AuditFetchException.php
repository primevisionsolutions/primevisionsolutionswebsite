<?php

declare(strict_types=1);

namespace App\SiteAudit\Http;

use RuntimeException;

/**
 * Exception levée lors de la validation ou du chargement sécurisé d'une page à auditer.
 */
final class AuditFetchException extends RuntimeException
{
    public function __construct(
        public readonly string $errorKey,
        string $message = '',
    ) {
        parent::__construct($message !== '' ? $message : $errorKey);
    }
}
