<?php

declare(strict_types=1);

namespace App\Blog\Block;

/**
 * Bloc sous-titre de niveau 3.
 */
final readonly class Heading3Block implements ArticleBlockInterface
{
    public function __construct(
        public string $text,
    ) {
    }

    public function type(): string
    {
        return 'heading3';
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
