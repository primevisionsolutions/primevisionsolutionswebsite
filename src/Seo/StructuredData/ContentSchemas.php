<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

use App\Localization\Contract\LocaleProviderInterface;
use App\Seo\Contract\ContentSchemasInterface;
use App\Seo\Service\CanonicalUrl;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;

/**
 * Construit les données structurées des contenus publiés, sans note, avis ni salaire.
 */
final class ContentSchemas implements ContentSchemasInterface
{
    public function __construct(
        private readonly CanonicalUrl $canonicalUrl,
        private readonly LocaleProviderInterface $locales,
        private readonly SettingsInterface $settings,
    ) {
    }

    public function service(string $path, string $name, string $description, array $plans): array
    {
        $organizationId = $this->canonicalUrl->absolute('/') . '#organization';

        return (new ServiceSchema($this->canonicalUrl->forPath($path), $name, $description, $plans, $organizationId))->toArray();
    }

    public function offerCatalog(string $path, string $name, array $services): array
    {
        $pageUrl = $this->canonicalUrl->forPath($path);
        $catalogs = [];
        foreach ($services as $service) {
            $offers = array_map(
                static fn (array $offer): OfferSchema => new OfferSchema($offer['name'], $offer['tagline'], $offer['price'], $offer['isMonthly']),
                $service['offers'],
            );
            $catalogs[] = new OfferCatalogSchema(
                name: $service['name'],
                url: $pageUrl . '#' . $service['code'],
                elements: $offers,
                description: $service['phrase'],
            );
        }

        return (new OfferCatalogSchema(name: $name, url: $pageUrl, elements: $catalogs, id: $pageUrl . '#catalog'))->toArray();
    }

    public function blog(string $path, string $name, string $description, array $posts): array
    {
        $postings = array_map(fn (array $post): BlogPostingSchema => new BlogPostingSchema(
            url: $this->canonicalUrl->forPath($post['path']),
            headline: $post['title'],
            publishedAt: $post['publishedAt'],
            imageUrl: $this->imageUrl($post['imagePath']),
        ), $posts);

        return (new BlogSchema($this->canonicalUrl->forPath($path), $name, $description, $postings))->toArray();
    }

    public function blogPosting(
        string $path,
        string $title,
        string $summary,
        string $publishedAt,
        string $modifiedAt,
        ?string $authorName,
        ?string $imagePath,
    ): array {
        $url = $this->canonicalUrl->forPath($path);

        return (new BlogPostingSchema(
            url: $url,
            headline: $title,
            publishedAt: $publishedAt,
            imageUrl: $this->imageUrl($imagePath),
            id: $url . '#article',
            description: $summary,
            modifiedAt: $modifiedAt,
            locale: $this->locales->current(),
            author: $authorName !== null
                ? ['@type' => 'Person', 'name' => $authorName]
                : ['@type' => 'Organization', 'name' => OrganizationSchema::NAME, 'url' => $this->canonicalUrl->absolute('/')],
        ))->toArray();
    }

    public function creativeWork(
        string $path,
        string $title,
        string $summary,
        ?int $year,
        string $sector,
        array $technologies,
        ?string $imagePath,
    ): array {
        return (new CreativeWorkSchema(
            pageUrl: $this->canonicalUrl->forPath($path),
            title: $title,
            summary: $summary,
            locale: $this->locales->current(),
            year: $year,
            sector: $sector,
            technologies: $technologies,
            imageUrl: $this->imageUrl($imagePath),
        ))->toArray();
    }

    public function jobPosting(
        string $path,
        string $title,
        string $descriptionHtml,
        string $publishedAt,
        string $reference,
        string $contractType,
    ): array {
        return (new JobPostingSchema(
            pageUrl: $this->canonicalUrl->forPath($path),
            homeUrl: $this->canonicalUrl->absolute('/'),
            title: $title,
            descriptionHtml: $descriptionHtml,
            publishedAt: $publishedAt,
            reference: $reference,
            contractType: $contractType,
            address: new PostalAddressSchema(
                (string) $this->settings->get(SettingKey::ContactStreet),
                (string) $this->settings->get(SettingKey::ContactCity),
            ),
        ))->toArray();
    }

    private function imageUrl(?string $path): ?string
    {
        return $path !== null ? $this->canonicalUrl->absolute($path) : null;
    }
}
