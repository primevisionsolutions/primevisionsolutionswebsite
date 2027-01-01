<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit une page qui rassemble plusieurs contenus.
 */
final readonly class CollectionPageSchema implements SchemaInterface
{
    public function __construct(
        private string $pageUrl,
        private string $name,
        private string $description,
        private ItemListSchema $items,
    ) {
    }

    public function toArray(): array
    {
        return [
            '@type' => 'CollectionPage',
            '@id' => $this->pageUrl . '#collection',
            'url' => $this->pageUrl,
            'name' => $this->name,
            'description' => $this->description,
            'mainEntity' => $this->items->toArray(),
        ];
    }
}
