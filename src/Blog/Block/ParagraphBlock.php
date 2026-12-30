<?php

declare(strict_types=1);

namespace App\Blog\Block;

/**
 * Bloc paragraphe contenant du HTML déjà nettoyé.
 */
final readonly class ParagraphBlock implements ArticleBlockInterface
{
    public function __construct(
        public string $html,
    ) {
    }

    public function type(): string
    {
        return 'paragraph';
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type(),
            'data' => ['html' => $this->html],
        ];
    }

    public function plainText(): string
    {
        return trim(html_entity_decode(strip_tags($this->html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
