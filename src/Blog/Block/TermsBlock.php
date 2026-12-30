<?php

declare(strict_types=1);

namespace App\Blog\Block;

/**
 * Bloc liste numérotée de termes et définitions.
 */
final readonly class TermsBlock implements ArticleBlockInterface
{
    /**
     * @param list<array{term: string, description: string}> $items
     */
    public function __construct(
        public array $items,
    ) {
    }

    public function type(): string
    {
        return 'terms';
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type(),
            'data' => ['items' => $this->items],
        ];
    }

    public function plainText(): string
    {
        $parts = [];
        foreach ($this->items as $item) {
            $parts[] = $item['term'] . ' ' . $item['description'];
        }

        return trim(implode(' ', $parts));
    }
}
