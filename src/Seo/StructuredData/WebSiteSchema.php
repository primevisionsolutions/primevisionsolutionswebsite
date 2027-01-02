<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Décrit le site web principal de l'agence sur la page d'accueil.
 */
final readonly class WebSiteSchema implements SchemaInterface
{
    public function __construct(
        private string $homeUrl,
        private string $locale,
    ) {
    }

    public function toArray(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => $this->homeUrl . '#website',
            'url' => $this->homeUrl,
            'name' => OrganizationSchema::NAME,
            'inLanguage' => $this->locale,
            'publisher' => [
                '@id' => $this->homeUrl . '#organization',
            ],
        ];
    }
}
