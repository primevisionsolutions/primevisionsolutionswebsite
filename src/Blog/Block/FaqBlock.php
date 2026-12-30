<?php

declare(strict_types=1);

namespace App\Blog\Block;

/**
 * Bloc questions fréquentes (accordéon).
 */
final readonly class FaqBlock implements ArticleBlockInterface
{
    /**
     * @param list<array{question: string, answer: string}> $items
     */
    public function __construct(
        public array $items,
    ) {
    }

    public function type(): string
    {
        return 'faq';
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
            $parts[] = $item['question'] . ' ' . $item['answer'];
        }

        return trim(implode(' ', $parts));
    }
}
