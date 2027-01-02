<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit un catalogue de formules, ou un catalogue de catalogues.
 */
final readonly class OfferCatalogSchema implements SchemaInterface
{
    /**
     * @param list<SchemaInterface> $elements
     */
    public function __construct(
        private string $name,
        private string $url,
        private array $elements,
        private ?string $id = null,
        private ?string $description = null,
    ) {
    }

    public function toArray(): array
    {
        $catalog = [
            '@type' => 'OfferCatalog',
            '@id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'url' => $this->url,
        ];

        return [
            ...array_filter($catalog, static fn (?string $value): bool => $value !== null),
            'itemListElement' => array_map(static fn (SchemaInterface $element): array => $element->toArray(), $this->elements),
        ];
    }
}
