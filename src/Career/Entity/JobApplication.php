<?php

declare(strict_types=1);

namespace App\Career\Entity;

use App\Career\Enum\ApplicationStatus;

/**
 * Représente une candidature enregistrée dans la table job_application.
 */
class JobApplication
{
    public function __construct(
        public readonly int $id,
        public readonly string $reference,
        public readonly ?int $offerId,
        public readonly string $offerTitle,
        public readonly ?string $offerRef,
        public readonly ?string $civility,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
        public readonly string $phone,
        public readonly ?string $message,
        public readonly string $cvStoredName,
        public readonly string $cvOriginalName,
        public readonly string $cvMime,
        public readonly int $cvSize,
        public readonly ApplicationStatus $status,
        public readonly ?string $internalNotes,
        public readonly bool $adminMailSent,
        public readonly bool $candidateMailSent,
        public readonly string $consentAt,
        public readonly string $createdAt,
        public readonly string $updatedAt,
    ) {
    }

    public function fullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }
}
