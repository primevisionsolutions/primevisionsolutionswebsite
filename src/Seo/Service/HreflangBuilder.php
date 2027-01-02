<?php

declare(strict_types=1);

namespace App\Seo\Service;

use App\Localization\Contract\LocaleProviderInterface;
use App\Localization\Entity\Locale;

/**
 * Donne les versions linguistiques d'une page, seulement si plusieurs langues sont proposées à Google.
 */
final class HreflangBuilder
{
    public function __construct(
        private readonly LocaleProviderInterface $locales,
        private readonly CanonicalUrl $canonicalUrl,
    ) {
    }

    /**
     * @return list<array{hreflang: string, url: string}>
     */
    public function forPath(string $path): array
    {
        $codes = $this->indexableCodes();
        if (count($codes) < 2) {
            return [];
        }

        $alternates = [];
        foreach ($codes as $code) {
            $alternates[] = ['hreflang' => $code, 'url' => $this->canonicalUrl->forPath($path, $code)];
        }
        $alternates[] = [
            'hreflang' => 'x-default',
            'url' => $this->canonicalUrl->forPath($path, $this->locales->default()->code),
        ];

        return $alternates;
    }

    /**
     * @return list<string>
     */
    public function indexableCodes(): array
    {
        return array_map(static fn (Locale $locale): string => $locale->code, $this->locales->indexable());
    }
}
