<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit la page de contact.
 */
final readonly class ContactPageSchema implements SchemaInterface
{
    public function __construct(
        private string $pageUrl,
        private string $name,
        private string $description,
    ) {
    }

    public function toArray(): array
    {
        return [
            '@type' => 'ContactPage',
            '@id' => $this->pageUrl . '#page',
            'url' => $this->pageUrl,
            'name' => $this->name,
            'description' => $this->description,
            'breadcrumb' => ['@id' => $this->pageUrl . '#breadcrumb'],
        ];
    }
}
