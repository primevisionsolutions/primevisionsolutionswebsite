<?php

declare(strict_types=1);

namespace App\Content\Schema;

/**
 * Définition immuable d'une section regroupant plusieurs champs modifiables.
 */
final readonly class SectionDefinition
{
    /**
     * @param array<string, FieldDefinition> $fields
     */
    public function __construct(
        public string $code,
        public string $label,
        public array $fields,
    ) {
    }
}
