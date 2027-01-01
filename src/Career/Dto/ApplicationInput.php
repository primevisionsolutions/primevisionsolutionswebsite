<?php

declare(strict_types=1);

namespace App\Career\Dto;

/**
 * Transporte les données validées d'une candidature et les métadonnées vérifiées du CV.
 */
final readonly class ApplicationInput
{
    public function __construct(
        public ?string $civility,
        public string $firstName,
        public string $lastName,
        public string $email,
        public string $phone,
        public ?string $message,
        public string $cvTmpPath,
        public string $cvOriginalName,
        public string $cvExtension,
        public string $cvMime,
        public int $cvSize,
    ) {
    }
}
