<?php

declare(strict_types=1);

namespace App\Seo\Controller\Site;

use App\Core\Http\Response;
use App\Core\Routing\UrlGenerator;
use App\Seo\Contract\SitemapEntry;
use App\Seo\Contract\SitemapProviderInterface;
use App\Seo\Service\CanonicalUrl;
use App\Seo\Service\HreflangBuilder;

/**
 * Rend le plan du site XML à partir des pages déclarées par chaque module.
 */
final class SitemapController
{
    /**
     * @param list<SitemapProviderInterface> $providers
     */
    public function __construct(
        private readonly array $providers,
        private readonly UrlGenerator $urls,
        private readonly CanonicalUrl $canonicalUrl,
        private readonly HreflangBuilder $hreflang,
    ) {
    }

    public function show(): Response
    {
        $codes = $this->hreflang->indexableCodes();
        $body = '';
        foreach ($this->providers as $provider) {
            foreach ($provider->entries() as $entry) {
                $body .= $this->renderEntry($entry, $codes);
            }
        }
        $namespace = count($codes) > 1 ? ' xmlns:xhtml="http://www.w3.org/1999/xhtml"' : '';
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . $namespace . ">\n"
            . $body . "</urlset>\n";

        return new Response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, follow',
        ]);
    }

    /**
     * @param list<string> $codes
     */
    private function renderEntry(SitemapEntry $entry, array $codes): string
    {
        $path = $this->urls->path($entry->routeName, $entry->routeParams);
        $details = $entry->lastModified !== null
            ? '<lastmod>' . $entry->lastModified->format('Y-m-d') . '</lastmod>'
            : '';
        foreach ($this->hreflang->forPath($path) as $alternate) {
            $details .= sprintf(
                '<xhtml:link rel="alternate" hreflang="%s" href="%s"/>',
                $this->escape($alternate['hreflang']),
                $this->escape($alternate['url']),
            );
        }

        $xml = '';
        foreach ($codes as $code) {
            $xml .= '  <url><loc>' . $this->escape($this->canonicalUrl->forPath($path, $code)) . '</loc>' . $details . "</url>\n";
        }

        return $xml;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
