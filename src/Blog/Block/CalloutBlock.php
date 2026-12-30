<?php

declare(strict_types=1);

namespace App\Blog\Block;

/**
 * Bloc encadré (« Notre conseil »).
 */
final readonly class CalloutBlock implements ArticleBlockInterface
{
    public function __construct(
        public string $title,
        public string $text,
    ) {
    }

    public function type(): string
    {
        return 'callout';
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type(),
            'data' => [
                'title' => $this->title,
                'text' => $this->text,
            ],
        ];
    }

    public function plainText(): string
    {
        return trim($this->title . ' ' . $this->text);
    }
}
