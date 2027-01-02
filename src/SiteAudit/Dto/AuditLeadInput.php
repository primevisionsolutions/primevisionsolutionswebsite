<?php

declare(strict_types=1);

namespace App\SiteAudit\Dto;

/**
 * Données validées du formulaire de demande de relecture d'audit.
 */
final readonly class AuditLeadInput
{
    public function __construct(
        public string $url,
        public string $name,
        public string $email,
        public string $company,
        public string $phone,
        public string $priority,
        public string $reportJson,
        public string $reportSignature,
    ) {
    }
}
