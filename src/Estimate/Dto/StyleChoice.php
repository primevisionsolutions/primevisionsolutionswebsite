<?php

declare(strict_types=1);

namespace App\Estimate\Dto;

/**
 * Réponses aux six questions du configurateur de style, avec le nom saisi par le visiteur.
 */
final readonly class StyleChoice
{
    /**
     * @param list<string> $contents
     */
    public function __construct(
        public string $activity,
        public string $mood,
        public string $color,
        public string $character,
        public string $layout,
        public array $contents = [],
        public string $brandName = '',
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toDetailsArray(): array
    {
        return [
            'activity' => $this->activity,
            'mood' => $this->mood,
            'color' => $this->color,
            'character' => $this->character,
            'layout' => $this->layout,
            'contents' => $this->contents,
            'brand_name' => $this->brandName,
        ];
    }
}
