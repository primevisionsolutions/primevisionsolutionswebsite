<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit l'agence : coordonnées, réseaux sociaux et adresse si elle est affichée.
 */
final readonly class OrganizationSchema implements SchemaInterface
{
    public const string NAME = 'Prime Vision Solutions';

    /**
     * @param list<string> $socialUrls
     */
    public function __construct(
        private string $homeUrl,
        private string $phone,
        private string $email,
        private array $socialUrls,
        private ?PostalAddressSchema $address,
    ) {
    }

    public function toArray(): array
    {
        $organization = [
            '@type' => 'Organization',
            '@id' => $this->homeUrl . '#organization',
            'name' => self::NAME,
            'url' => $this->homeUrl,
            'telephone' => $this->phone,
            'email' => $this->email,
        ];
        if ($this->socialUrls !== []) {
            $organization['sameAs'] = $this->socialUrls;
        }
        if ($this->address !== null && !$this->address->isEmpty()) {
            $organization['address'] = $this->address->toArray();
        }

        return $organization;
    }
}
