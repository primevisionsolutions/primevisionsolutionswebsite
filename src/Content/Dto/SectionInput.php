<?php

declare(strict_types=1);

namespace App\Content\Dto;

/**
 * Transporte la saisie POST d'une section de contenus modifiables ou la réinitialisation d'un champ.
 */
final readonly class SectionInput
{
    /**
     * @param array<string, mixed> $values
     */
    public function __construct(
        public string $page,
        public string $section,
        public string $locale,
        public array $values,
        public ?string $resetFieldCode = null,
    ) {
    }
}
