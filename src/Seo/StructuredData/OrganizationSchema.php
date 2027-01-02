<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit l'agence : identité légale, logo, image, zone servie, coordonnées et réseaux sociaux.
 */
final readonly class OrganizationSchema implements SchemaInterface
{
    public const string NAME = 'Prime Vision Solutions';
    public const string LEGAL_NAME = 'PRIME VISION SOLUTIONS';
    public const string LOGO_PATH = '/assets/images/logo/logo-couleur.png';
    public const int LOGO_WIDTH = 2000;
    public const int LOGO_HEIGHT = 450;

    /**
     * @param list<string> $socialUrls
     */
    public function __construct(
        private string $homeUrl,
        private string $phone,
        private string $email,
        private array $socialUrls,
        private ?PostalAddressSchema $address,
        private string $logoUrl = '',
        private string $imageUrl = '',
    ) {
    }

    public function toArray(): array
    {
        $organization = [
            '@type' => ['Organization', 'ProfessionalService'],
            '@id' => $this->homeUrl . '#organization',
            'name' => self::NAME,
            'legalName' => self::LEGAL_NAME,
            'url' => $this->homeUrl,
            'telephone' => $this->phone,
            'email' => $this->email,
            'areaServed' => [
                '@type' => 'Country',
                'name' => 'France',
            ],
        ];
        if ($this->logoUrl !== '') {
            $organization['logo'] = [
                '@type' => 'ImageObject',
                'url' => $this->logoUrl,
                'width' => self::LOGO_WIDTH,
                'height' => self::LOGO_HEIGHT,
            ];
        }
        if ($this->imageUrl !== '') {
            $organization['image'] = $this->imageUrl;
        }
        if ($this->socialUrls !== []) {
            $organization['sameAs'] = $this->socialUrls;
        }
        if ($this->address !== null && !$this->address->isEmpty()) {
            $organization['address'] = $this->address->toArray();
        }

        return $organization;
    }
}
