<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit une formule et son prix hors taxes.
 */
final readonly class OfferSchema implements SchemaInterface
{
    /**
     * @param bool|null $isMonthly null : aucun détail de prix, sinon précise « hors taxes » et « par mois »
     */
    public function __construct(
        private string $name,
        private string $description,
        private int $price,
        private ?bool $isMonthly = null,
    ) {
    }

    public function toArray(): array
    {
        $offer = [
            '@type' => 'Offer',
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'priceCurrency' => 'EUR',
        ];
        if ($this->isMonthly === null) {
            return $offer;
        }

        $offer['priceSpecification'] = [
            '@type' => 'UnitPriceSpecification',
            'price' => $this->price,
            'priceCurrency' => 'EUR',
            'valueAddedTaxIncluded' => false,
        ];
        if ($this->isMonthly) {
            $offer['priceSpecification']['unitCode'] = 'MON';
        }

        return $offer;
    }
}
