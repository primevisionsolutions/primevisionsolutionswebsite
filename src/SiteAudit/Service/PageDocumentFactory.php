<?php

declare(strict_types=1);

namespace App\SiteAudit\Service;

use App\SiteAudit\Dto\PageDocument;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Analyse le HTML une seule fois via DOMDocument (sans accès réseau) pour tous les critères d'audit.
 */
final class PageDocumentFactory
{
    public function parse(string $html, string $robotsTxt = ''): PageDocument
    {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $html !== '' && $dom->loadHTML(
            '<?xml encoding="utf-8" ?>' . $html,
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            return new PageDocument(
                null, null, '', '', 0, 0, '', '', false, false, false, 0,
                [], [], [], [], 0, 0, false, [], [], [], $robotsTxt,
            );
        }

        $xpath = new DOMXPath($dom);
        [$landmarks, $hasMain] = $this->extractLandmarks($xpath);
        $htmlEl = $dom->getElementsByTagName('html')->item(0);
        $robots = strtolower($this->metaContent($xpath, 'name', 'robots') . ' ' . $this->metaContent($xpath, 'name', 'googlebot'));

        return new PageDocument(
            dom: $dom,
            xpath: $xpath,
            title: $this->textOfFirst($xpath, '//head/title | //title'),
            description: $this->metaContent($xpath, 'name', 'description'),
            h1Count: $this->nodeCount($xpath, '//h1'),
            h2Count: $this->nodeCount($xpath, '//h2'),
            lang: $htmlEl instanceof DOMElement ? trim($htmlEl->getAttribute('lang')) : '',
            canonical: $this->findLinkHref($xpath, 'canonical'),
            hasNoindex: str_contains($robots, 'noindex'),
            hasViewport: str_contains(strtolower($this->metaContent($xpath, 'name', 'viewport')), 'width=device-width'),
            hasFavicon: $this->findLinkHref($xpath, 'icon', true) !== '',
            blockingHeadScripts: $this->countBlockingHeadScripts($xpath),
            jsonLd: $this->extractJsonLd($xpath),
            openGraph: $this->extractOpenGraph($xpath),
            images: $this->extractImages($xpath),
            links: $this->extractLinks($xpath),
            formCount: $this->nodeCount($xpath, '//form'),
            landmarkCount: $landmarks,
            hasMainLandmark: $hasMain,
            scriptSrcs: $this->extractAttrList($xpath, '//script[@src]', 'src'),
            iframeSrcs: $this->extractAttrList($xpath, '//iframe[@src]', 'src'),
            classTokens: $this->extractClassTokens($xpath),
            robotsTxt: $robotsTxt,
        );
    }

    private function textOfFirst(DOMXPath $xpath, string $query): string
    {
        $nodes = $xpath->query($query);
        if ($nodes === false || $nodes->length === 0) {
            return '';
        }

        return trim((string) preg_replace('/\s+/u', ' ', (string) $nodes->item(0)?->textContent));
    }

    private function metaContent(DOMXPath $xpath, string $attr, string $value): string
    {
        foreach ($xpath->query('//meta[@' . $attr . ']') ?: [] as $node) {
            if ($node instanceof DOMElement && strtolower(trim($node->getAttribute($attr))) === strtolower($value)) {
                return trim($node->getAttribute('content'));
            }
        }

        return '';
    }

    private function findLinkHref(DOMXPath $xpath, string $relMatch, bool $partial = false): string
    {
        foreach ($xpath->query('//link[@rel and @href]') ?: [] as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }
            $rel = strtolower(trim($node->getAttribute('rel')));
            $matched = $partial ? str_contains($rel, $relMatch) : in_array($relMatch, preg_split('/\s+/', $rel) ?: [], true);
            $href = trim($node->getAttribute('href'));
            if ($matched && $href !== '') {
                return $href;
            }
        }

        return '';
    }

    private function countBlockingHeadScripts(DOMXPath $xpath): int
    {
        $count = 0;
        foreach ($xpath->query('//head//script[@src]') ?: [] as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }
            $type = strtolower(trim($node->getAttribute('type')));
            if ($type !== 'module' && $type !== 'application/ld+json' && !$node->hasAttribute('defer') && !$node->hasAttribute('async')) {
                $count++;
            }
        }

        return $count;
    }

    /** @return list<array<string, mixed>> */
    private function extractJsonLd(DOMXPath $xpath): array
    {
        $items = [];
        foreach ($xpath->query('//script[@type]') ?: [] as $node) {
            if ($node instanceof DOMElement && strtolower(trim($node->getAttribute('type'))) === 'application/ld+json') {
                $decoded = json_decode(trim($node->textContent), true);
                if (is_array($decoded)) {
                    $items[] = $decoded;
                }
            }
        }

        return $items;
    }

    /** @return array<string, string> */
    private function extractOpenGraph(DOMXPath $xpath): array
    {
        $og = [];
        foreach ($xpath->query('//meta[@property and @content]') ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $prop = strtolower(trim($node->getAttribute('property')));
                if (str_starts_with($prop, 'og:')) {
                    $og[$prop] = trim($node->getAttribute('content'));
                }
            }
        }

        return $og;
    }

    /** @return list<array{src: string, alt: ?string, hasWidth: bool, hasHeight: bool}> */
    private function extractImages(DOMXPath $xpath): array
    {
        $images = [];
        foreach ($xpath->query('//img') ?: [] as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }
            $src = trim($node->getAttribute('src'));
            $images[] = [
                'src' => $src !== '' ? $src : trim($node->getAttribute('data-src')),
                'alt' => $node->hasAttribute('alt') ? trim($node->getAttribute('alt')) : null,
                'hasWidth' => trim($node->getAttribute('width')) !== '',
                'hasHeight' => trim($node->getAttribute('height')) !== '',
            ];
        }

        return $images;
    }

    /** @return list<array{href: string, text: string}> */
    private function extractLinks(DOMXPath $xpath): array
    {
        $links = [];
        foreach ($xpath->query('//a[@href]') ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $links[] = [
                    'href' => trim($node->getAttribute('href')),
                    'text' => trim((string) preg_replace('/\s+/u', ' ', $node->textContent)),
                ];
            }
        }

        return $links;
    }

    /** @return array{0: int, 1: bool} */
    private function extractLandmarks(DOMXPath $xpath): array
    {
        $hasMain = $this->nodeCount($xpath, '//main | //*[@role="main"]') > 0;
        $count = $hasMain ? 1 : 0;
        foreach (['//header | //*[@role="banner"]', '//nav | //*[@role="navigation"]', '//footer | //*[@role="contentinfo"]'] as $q) {
            if ($this->nodeCount($xpath, $q) > 0) {
                $count++;
            }
        }

        return [$count, $hasMain];
    }

    /** @return list<string> */
    private function extractAttrList(DOMXPath $xpath, string $query, string $attr): array
    {
        $items = [];
        foreach ($xpath->query($query) ?: [] as $node) {
            if ($node instanceof DOMElement && trim($node->getAttribute($attr)) !== '') {
                $items[] = strtolower(trim($node->getAttribute($attr)));
            }
        }

        return $items;
    }

    /** @return list<string> */
    private function extractClassTokens(DOMXPath $xpath): array
    {
        $tokens = [];
        foreach ($xpath->query('//*[@class or @id]') ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $raw = strtolower(trim($node->getAttribute('class') . ' ' . $node->getAttribute('id')));
                if ($raw !== '') {
                    $tokens[] = $raw;
                }
            }
        }

        return $tokens;
    }

    private function nodeCount(DOMXPath $xpath, string $query): int
    {
        $nodes = $xpath->query($query);

        return $nodes === false ? 0 : $nodes->length;
    }
}
