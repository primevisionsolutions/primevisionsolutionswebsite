<?php

declare(strict_types=1);

namespace App\Page\Dto;

/**
 * Représente un lien de navigation du site public.
 */
final readonly class NavigationItem
{
    public function __construct(
        public string $label,
        public string $url,
        public bool $external = false,
    ) {
    }
}
