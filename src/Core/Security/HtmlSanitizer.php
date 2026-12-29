<?php

declare(strict_types=1);

namespace App\Core\Security;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;

/**
 * Analyse un fragment HTML avec Dom\HTMLDocument et le reconstruit selon une liste blanche stricte.
 */
final class HtmlSanitizer
{
    /** @var list<string> */
    private const array ALLOWED_TAGS = [
        'p', 'h2', 'h3', 'ul', 'ol', 'li', 'strong', 'em', 'a', 'br',
        'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td',
    ];

    /** @var list<string> */
    private const array DROPPED_TAGS = ['script', 'style'];

    public function sanitize(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $wrapped = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>';
        $document = HTMLDocument::createFromString($wrapped, LIBXML_NOERROR);
        $body = $document->body;
        if ($body === null) {
            return '';
        }

        return $this->renderChildren($body);
    }

    private function renderChildren(Node $parent): string
    {
        $output = '';
        foreach ($parent->childNodes as $child) {
            if ($child instanceof Text) {
                $output .= htmlspecialchars($child->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                continue;
            }
            if ($child instanceof Element) {
                $output .= $this->renderElement($child);
            }
        }

        return $output;
    }

    private function renderElement(Element $element): string
    {
        $tag = strtolower($element->tagName);
        if (in_array($tag, self::DROPPED_TAGS, true)) {
            return '';
        }

        if (!in_array($tag, self::ALLOWED_TAGS, true)) {
            return $this->renderChildren($element);
        }

        if ($tag === 'br') {
            return '<br>';
        }

        $attributes = '';
        if ($tag === 'a') {
            $safeHref = $this->sanitizeHref($element->getAttribute('href'));
            if ($safeHref !== null) {
                $attributes = sprintf(' href="%s"', htmlspecialchars($safeHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
            }
        }

        return sprintf('<%s%s>%s</%s>', $tag, $attributes, $this->renderChildren($element), $tag);
    }

    private function sanitizeHref(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $href = trim($raw);
        if ($href === '' || str_contains($href, '\\') || preg_match('/[\x00-\x1F\x7F]/', $href) === 1) {
            return null;
        }

        if (str_starts_with($href, '/') && !str_starts_with($href, '//')) {
            return $href;
        }

        $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));
        if (in_array($scheme, ['https', 'mailto', 'tel'], true)) {
            return $href;
        }

        return null;
    }
}
