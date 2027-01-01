<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit une liste ordonnée de pages.
 */
final readonly class ItemListSchema implements SchemaInterface
{
    /**
     * @param list<array{name: string, url: string}> $items
     */
    public function __construct(
        private array $items,
        private ?string $id = null,
    ) {
    }

    public function toArray(): array
    {
        $elements = [];
        foreach ($this->items as $index => $item) {
            $elements[] = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $item['name'], 'url' => $item['url']];
        }
        $list = ['@type' => 'ItemList'];
        if ($this->id !== null) {
            $list['@id'] = $this->id;
        }

        return [...$list, 'itemListElement' => $elements];
    }
}
