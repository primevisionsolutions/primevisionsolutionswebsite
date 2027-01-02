<?php

declare(strict_types=1);

namespace App\Seo\View;

use App\Core\View\ViewHelperInterface;
use App\Localization\Contract\LocaleProviderInterface;
use App\Seo\Service\CanonicalUrl;
use App\Seo\Service\HreflangBuilder;
use App\Seo\Service\ShareImageResolver;
use Closure;

/**
 * Expose aux gabarits les fonctions du composant de référencement : adresses, langues et JSON-LD.
 */
final class SeoHelper implements ViewHelperInterface
{
    /** Codes de région repris du site actuel. */
    private const array OPEN_GRAPH_LOCALES = ['fr' => 'fr_FR', 'en' => 'en_US', 'it' => 'it_IT'];

    public function __construct(
        private readonly LocaleProviderInterface $locales,
        private readonly CanonicalUrl $canonicalUrl,
        private readonly HreflangBuilder $hreflang,
        private readonly ShareImageResolver $shareImages,
    ) {
    }

    /**
     * @return array<string, Closure>
     */
    public function functions(): array
    {
        return [
            'seo_canonical' => fn (string $path): string => $this->escape($this->canonicalUrl->forPath($path)),
            'seo_absolute' => fn (string $path): string => $this->escape($this->canonicalUrl->absolute($path)),
            'seo_alternates' => fn (string $path): array => $this->hreflang->forPath($path),
            'seo_locale_is_indexable' => fn (): bool => in_array($this->locales->current(), $this->hreflang->indexableCodes(), true),
            'seo_og_locale' => fn (): string => self::OPEN_GRAPH_LOCALES[$this->locales->current()] ?? '',
            'seo_share_image' => fn (string $path, ?array $provided = null): array => $this->shareImages->resolve($path, $provided),
            'seo_json_ld' => fn (array $data): string => $this->encodeJsonLd($data),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function encodeJsonLd(array $data): string
    {
        return (string) json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
        );
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
