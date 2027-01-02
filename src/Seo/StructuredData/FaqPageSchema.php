<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit les questions et réponses affichées sur une page.
 */
final readonly class FaqPageSchema implements SchemaInterface
{
    /**
     * @param list<array{question: string, answer: string}> $items
     */
    public function __construct(
        private string $pageUrl,
        private array $items,
    ) {
    }

    public function toArray(): array
    {
        $entities = array_map(static fn (array $item): array => [
            '@type' => 'Question',
            'name' => $item['question'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
        ], $this->items);

        return ['@type' => 'FAQPage', '@id' => $this->pageUrl . '#faq', 'mainEntity' => $entities];
    }
}
