<?php

declare(strict_types=1);

namespace App\Blog\Block;

/**
 * Bloc titre de niveau 2 structurant le sommaire de l'article.
 */
final readonly class Heading2Block implements ArticleBlockInterface
{
    public function __construct(
        public string $text,
    ) {
    }

    public function type(): string
    {
        return 'heading2';
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type(),
            'data' => ['text' => $this->text],
        ];
    }

    public function plainText(): string
    {
        return $this->text;
    }
}
