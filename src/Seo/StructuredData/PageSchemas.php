<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

use App\Core\Security\SafeUrl;
use App\Localization\Contract\LocaleProviderInterface;
use App\Seo\Contract\PageSchemasInterface;
use App\Seo\Service\CanonicalUrl;
use App\Seo\Service\ShareImageResolver;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;

/**
 * Construit les données structurées communes aux pages, avec les adresses canoniques de la langue affichée.
 */
final class PageSchemas implements PageSchemasInterface
{
    public function __construct(
        private readonly CanonicalUrl $canonicalUrl,
        private readonly LocaleProviderInterface $locales,
        private readonly SettingsInterface $settings,
        private readonly ShareImageResolver $shareImages,
    ) {
    }

    public function graph(?array ...$schemas): array
    {
        return [
            '@context' => 'https://schema.org',
            '@graph' => array_values(array_filter($schemas, static fn (?array $schema): bool => $schema !== null)),
        ];
    }

    public function breadcrumbs(string $path, array $items): array
    {
        return (new BreadcrumbListSchema($this->canonicalUrl->forPath($path), $this->resolve($items)))->toArray();
    }

    public function faq(string $path, array $items, string $answerKey = 'reponse'): ?array
    {
        $questions = [];
        foreach ($items as $item) {
            $question = trim((string) ($item['question'] ?? ''));
            $answer = trim((string) ($item[$answerKey] ?? ''));
            if ($question !== '' && $answer !== '') {
                $questions[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return $questions !== [] ? (new FaqPageSchema($this->canonicalUrl->forPath($path), $questions))->toArray() : null;
    }

    public function organization(): array
    {
        $socialUrls = [];
        foreach ([SettingKey::SocialFacebook, SettingKey::SocialInstagram, SettingKey::SocialLinkedin] as $key) {
            $url = trim($this->setting($key));
            if (SafeUrl::isHttps($url)) {
                $socialUrls[] = $url;
            }
        }
        $address = (bool) $this->settings->get(SettingKey::SeoLocalAddress)
            ? new PostalAddressSchema($this->setting(SettingKey::ContactStreet), $this->setting(SettingKey::ContactCity))
            : null;

        $homeUrl = $this->canonicalUrl->absolute('/');
        $shareImage = $this->shareImages->resolve('/');

        return (new OrganizationSchema(
            homeUrl: $homeUrl,
            phone: $this->setting(SettingKey::ContactPhone),
            email: $this->setting(SettingKey::ContactEmail),
            socialUrls: $socialUrls,
            address: $address,
            logoUrl: $this->canonicalUrl->absolute(OrganizationSchema::LOGO_PATH),
            imageUrl: $this->canonicalUrl->absolute($shareImage['src']),
        ))->toArray();
    }

    public function webSite(): array
    {
        return (new WebSiteSchema(
            homeUrl: $this->canonicalUrl->absolute('/'),
            locale: $this->locales->current(),
        ))->toArray();
    }

    public function contactPage(string $path, string $name, string $description): array
    {
        return (new ContactPageSchema($this->canonicalUrl->forPath($path), $name, $description))->toArray();
    }

    public function webApplication(string $path, string $name, string $description, string $category, bool $isFree = false): array
    {
        return (new WebApplicationSchema(
            pageUrl: $this->canonicalUrl->forPath($path),
            name: $name,
            description: $description,
            category: $category,
            locale: $this->locales->current(),
            isFree: $isFree,
        ))->toArray();
    }

    public function itemList(string $path, array $items): array
    {
        return (new ItemListSchema($this->resolve($items), $this->canonicalUrl->forPath($path) . '#list'))->toArray();
    }

    public function collectionPage(string $path, string $name, string $description, array $items): array
    {
        return (new CollectionPageSchema(
            $this->canonicalUrl->forPath($path),
            $name,
            $description,
            new ItemListSchema($this->resolve($items)),
        ))->toArray();
    }

    /**
     * @param list<array{name: string, path: string}> $items
     * @return list<array{name: string, url: string}>
     */
    private function resolve(array $items): array
    {
        return array_map(
            fn (array $item): array => ['name' => $item['name'], 'url' => $this->canonicalUrl->forPath($item['path'])],
            $items,
        );
    }

    private function setting(SettingKey $key): string
    {
        return (string) $this->settings->get($key);
    }
}
