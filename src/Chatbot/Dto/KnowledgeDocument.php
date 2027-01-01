<?php

declare(strict_types=1);

namespace App\Chatbot\Dto;

/**
 * Un texte publié, son adresse sur le site et, pour une publication programmée, sa date de mise en ligne (UTC).
 */
final readonly class KnowledgeDocument
{
    public function __construct(
        public string $type,
        public string $key,
        public string $title,
        public string $url,
        public string $text,
        public ?string $visibleFrom = null,
    ) {
    }
}
