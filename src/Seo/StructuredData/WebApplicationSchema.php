<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit un outil gratuit du site : audit, simulateurs ou configurateur.
 */
final readonly class WebApplicationSchema implements SchemaInterface
{
    public function __construct(
        private string $pageUrl,
        private string $name,
        private string $description,
        private string $category,
        private string $locale,
        private bool $isFree,
    ) {
    }

    public function toArray(): array
    {
        $application = [
            '@type' => 'WebApplication',
            '@id' => $this->pageUrl . '#application',
            'name' => $this->name,
            'description' => $this->description,
            'url' => $this->pageUrl,
            'applicationCategory' => $this->category,
            'operatingSystem' => 'All',
            'inLanguage' => $this->locale,
        ];
        if ($this->isFree) {
            $application['offers'] = ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'];
        }

        return $application;
    }
}
