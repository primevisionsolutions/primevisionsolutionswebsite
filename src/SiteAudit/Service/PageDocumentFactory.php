<?php

declare(strict_types=1);

namespace App\SiteAudit\Service;

use App\SiteAudit\Dto\PageDocument;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Analyse le HTML une seule fois via DOMDocument (sans accès réseau) pour tous les critères d'audit.
 */
final class PageDocumentFactory
{
    public function parse(string $html, string $robotsTxt = ''): PageDocument
    {
        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $html !== '' && $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (!$loaded) {
            return new PageDocument(null, null, '', '', 0, 0, '', '', false, false, false, 0, [], [], [], [], 0, 0, false, [], [], [], $robotsTxt, []);
        }

        $xpath = new DOMXPath($dom);
        [$landmarks, $hasMain] = $this->extractLandmarks($xpath);
        $htmlEl = $dom->getElementsByTagName('html')->item(0);
        $robots = strtolower($this->metaContent($xpath, 'name', 'robots') . ' ' . $this->metaContent($xpath, 'name', 'googlebot'));

        return new PageDocument(
            $dom, $xpath, $this->textOfFirst($xpath, '//head/title | //title'),
            $this->metaContent($xpath, 'name', 'description'), $this->nodeCount($xpath, '//h1'),
            $this->nodeCount($xpath, '//h2'), $htmlEl instanceof DOMElement ? trim($htmlEl->getAttribute('lang')) : '',
            $this->findLinkHref($xpath, 'canonical'), str_contains($robots, 'noindex'),
            preg_match('/width\s*=\s*device-width/i', $this->metaContent($xpath, 'name', 'viewport')) === 1,
            $this->findLinkHref($xpath, 'icon', true) !== '', $this->countBlockingHeadScripts($xpath),
            $this->extractJsonLd($xpath), $this->extractOpenGraph($xpath), $this->extractImages($xpath),
            $this->extractLinks($xpath), $this->nodeCount($xpath, '//form'), $landmarks, $hasMain,
            $this->extractAttrList($xpath, '//script[@src]', 'src'), $this->extractAttrList($xpath, '//iframe[@src]', 'src'),
            $this->extractClassTokens($xpath), $robotsTxt, $this->extractActionButtons($xpath),
        );
    }

    private function textOfFirst(DOMXPath $xpath, string $query): string
    {
        $nodes = $xpath->query($query);

        if ($nodes === false || $nodes->length === 0) {
            return '';
        }
        $first = $nodes->item(0);

        return $first instanceof DOMNode ? $this->cleanText($first->textContent) : '';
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
        /** @var iterable<DOMElement> $nodes La requête ne vise que des éléments. */
        $nodes = $xpath->query('//link[@rel and @href]') ?: [];
        foreach ($nodes as $node) {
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
            if ($node instanceof DOMElement) {
                $type = strtolower(trim($node->getAttribute('type')));
                if ($type !== 'module' && $type !== 'application/ld+json' && !$node->hasAttribute('defer') && !$node->hasAttribute('async')) {
                    $count++;
                }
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
            if ($node instanceof DOMElement && str_starts_with($prop = strtolower(trim($node->getAttribute('property'))), 'og:')) {
                $og[$prop] = trim($node->getAttribute('content'));
            }
        }

        return $og;
    }

    /** @return list<array{src: string, alt: ?string, hasWidth: bool, hasHeight: bool, hasModernSource: bool}> */
    private function extractImages(DOMXPath $xpath): array
    {
        $images = [];
        foreach ($xpath->query('//img') ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $src = trim($node->getAttribute('src'));
                $images[] = [
                    'src' => $src !== '' ? $src : trim($node->getAttribute('data-src')),
                    'alt' => $node->hasAttribute('alt') ? trim($node->getAttribute('alt')) : null,
                    'hasWidth' => trim($node->getAttribute('width')) !== '',
                    'hasHeight' => trim($node->getAttribute('height')) !== '',
                    'hasModernSource' => $this->hasModernPictureSource($node),
                ];
            }
        }

        return $images;
    }

    private function hasModernPictureSource(DOMElement $img): bool
    {
        $parent = $img->parentNode;
        while ($parent instanceof DOMElement && strtolower($parent->tagName) === 'source') {
            $parent = $parent->parentNode;
        }
        if (!$parent instanceof DOMElement || strtolower($parent->tagName) !== 'picture') {
            return false;
        }
        foreach ($parent->getElementsByTagName('source') as $source) {
            $type = strtolower($source->getAttribute('type'));
            $srcset = strtolower($source->getAttribute('srcset'));
            if (str_contains($type, 'webp') || str_contains($type, 'avif') || preg_match('/\.(webp|avif)(?:[\s?,]|$)/', $srcset) === 1) {
                return true;
            }
        }

        return false;
    }

    /** @return list<array{href: string, text: string}> */
    private function extractLinks(DOMXPath $xpath): array
    {
        $links = [];
        foreach ($xpath->query('//a[@href]') ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $links[] = ['href' => trim($node->getAttribute('href')), 'text' => $this->cleanText($node->textContent)];
            }
        }

        return $links;
    }

    /** @return list<string> */
    private function extractActionButtons(DOMXPath $xpath): array
    {
        $buttons = [];
        foreach ($xpath->query('//button | //input[translate(@type,"SUBMIT","submit")="submit"]') ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $label = strtolower($node->tagName) === 'input' ? $node->getAttribute('value') : $node->textContent;
                if (($clean = $this->cleanText($label)) !== '') {
                    $buttons[] = $clean;
                }
            }
        }

        return $buttons;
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
            if ($node instanceof DOMElement && ($val = strtolower(trim($node->getAttribute($attr)))) !== '') {
                $items[] = $val;
            }
        }

        return $items;
    }

    /** @return list<string> */
    private function extractClassTokens(DOMXPath $xpath): array
    {
        $tokens = [];
        foreach ($xpath->query('//*[@class or @id]') ?: [] as $node) {
            if ($node instanceof DOMElement && ($raw = strtolower(trim($node->getAttribute('class') . ' ' . $node->getAttribute('id')))) !== '') {
                $tokens[] = $raw;
            }
        }

        return $tokens;
    }

    private function nodeCount(DOMXPath $xpath, string $query): int
    {
        $nodes = $xpath->query($query);

        return $nodes === false ? 0 : $nodes->length;
    }

    private function cleanText(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
