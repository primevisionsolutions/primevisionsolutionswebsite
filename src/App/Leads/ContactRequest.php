<?php

declare(strict_types=1);

namespace App\Leads;

/**
 * Demande de contact enregistrée dans la table contact_requests (consultable dans /admin).
 */
final class ContactRequest
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $phone,
        public readonly ?string $company,
        public readonly string $subject,
        public readonly string $message,
        public readonly string $serviceCode,
        public readonly string $status = 'new',
    ) {
    }
}
