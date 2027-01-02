<?php

declare(strict_types=1);

namespace App\Content\Schema;

use App\Content\Enum\FieldType;

/**
 * Définition immuable d'un champ modifiable dans un schéma de page.
 */
final readonly class FieldDefinition
{
    /**
     * @param array<string, string> $options
     * @param array<string, FieldDefinition> $itemFields
     */
    public function __construct(
        public string $key,
        public FieldType $type,
        public string $label,
        public mixed $default = null,
        public ?int $max = null,
        public array $options = [],
        public array $itemFields = [],
    ) {
    }
}
