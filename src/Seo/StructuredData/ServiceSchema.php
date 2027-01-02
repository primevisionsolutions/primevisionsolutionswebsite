<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit un service de l'agence et la fourchette de prix de ses formules.
 */
final readonly class ServiceSchema implements SchemaInterface
{
    /**
     * @param list<array{name: string, tagline: string, price: int}> $plans
     */
    public function __construct(
        private string $pageUrl,
        private string $name,
        private string $description,
        private array $plans,
        private ?string $organizationId = null,
    ) {
    }

    public function toArray(): array
    {
        $provider = $this->organizationId !== null && $this->organizationId !== ''
            ? ['@id' => $this->organizationId]
            : ['@type' => 'Organization', 'name' => OrganizationSchema::NAME];
        $service = [
            '@type' => 'Service',
            '@id' => $this->pageUrl . '#service',
            'name' => $this->name,
            'description' => $this->description,
            'provider' => $provider,
            'url' => $this->pageUrl,
        ];
        if ($this->plans === []) {
            return $service;
        }

        $prices = array_column($this->plans, 'price');
        $service['offers'] = [
            '@type' => 'AggregateOffer',
            'lowPrice' => min($prices),
            'highPrice' => max($prices),
            'priceCurrency' => 'EUR',
            'offerCount' => count($this->plans),
            'offers' => array_map(
                static fn (array $plan): array => (new OfferSchema($plan['name'], $plan['tagline'], $plan['price']))->toArray(),
                $this->plans,
            ),
        ];

        return $service;
    }
}
