<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit le fil d'Ariane d'une page.
 */
final readonly class BreadcrumbListSchema implements SchemaInterface
{
    /**
     * @param list<array{name: string, url: string}> $items
     */
    public function __construct(
        private string $pageUrl,
        private array $items,
    ) {
    }

    public function toArray(): array
    {
        $elements = [];
        foreach ($this->items as $index => $item) {
            $elements[] = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $item['name'], 'item' => $item['url']];
        }

        return ['@type' => 'BreadcrumbList', '@id' => $this->pageUrl . '#breadcrumb', 'itemListElement' => $elements];
    }
}
