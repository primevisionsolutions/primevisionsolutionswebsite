<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit l'adresse postale de l'agence à partir de la rue et de la ligne « code postal ville ».
 */
final readonly class PostalAddressSchema implements SchemaInterface
{
    public function __construct(
        private string $street,
        private string $cityLine,
    ) {
    }

    public function isEmpty(): bool
    {
        return trim($this->street) === '' && trim($this->cityLine) === '';
    }

    public function toArray(): array
    {
        $city = trim((string) preg_replace('/,\s*France$/i', '', trim($this->cityLine)));
        $postalCode = '';
        if (preg_match('/^(\d{5})\s+(.+)$/u', $city, $matches) === 1) {
            $postalCode = $matches[1];
            $city = trim($matches[2]);
        }

        return array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => trim($this->street),
            'postalCode' => $postalCode,
            'addressLocality' => $city,
            'addressCountry' => 'FR',
        ], static fn (string $value): bool => $value !== '');
    }
}
