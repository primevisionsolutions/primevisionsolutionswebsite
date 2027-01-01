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

    /** @var array<string, string> */
    private const array TAG_ALIASES = [
        'b' => 'strong',
        'i' => 'em',
        'div' => 'p',
    ];

    /** @var list<string> */
    private const array BLOCK_TAGS = ['p', 'h2', 'h3', 'ul', 'ol', 'blockquote', 'table'];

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

        return $this->renderTopLevel($body);
    }

    private function renderTopLevel(Node $body): string
    {
        $output = '';
        $inlineBuffer = '';

        foreach ($body->childNodes as $child) {
            if ($child instanceof Element && $this->isTopLevelBlock($child)) {
                $output .= $this->flushInlineBuffer($inlineBuffer);
                $inlineBuffer = '';
                $output .= $this->renderElement($child);
                continue;
            }
            $inlineBuffer .= $this->renderNode($child);
        }

        return $output . $this->flushInlineBuffer($inlineBuffer);
    }

    private function isTopLevelBlock(Node $node): bool
    {
        if (!$node instanceof Element) {
            return false;
        }
        $tag = $this->normalizeTag(strtolower($node->tagName));

        return in_array($tag, self::BLOCK_TAGS, true);
    }

    private function flushInlineBuffer(string $buffer): string
    {
        $trimmed = trim($buffer);
        if ($trimmed === '' || strip_tags($trimmed) === '') {
            return '';
        }

        return '<p>' . $trimmed . '</p>';
    }

    private function renderChildren(Node $parent): string
    {
        $output = '';
        foreach ($parent->childNodes as $child) {
            $output .= $this->renderNode($child);
        }

        return $output;
    }

    private function renderNode(Node $node): string
    {
        if ($node instanceof Text) {
            return htmlspecialchars($node->data, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        if ($node instanceof Element) {
            return $this->renderElement($node);
        }

        return '';
    }

    private function renderElement(Element $element): string
    {
        $rawTag = strtolower($element->tagName);
        if (in_array($rawTag, self::DROPPED_TAGS, true)) {
            return '';
        }

        $tag = $this->normalizeTag($rawTag);
        if (!in_array($tag, self::ALLOWED_TAGS, true)) {
            return $this->renderChildren($element);
        }
        if ($tag === 'br') {
            return '<br>';
        }
        if ($tag === 'a') {
            return $this->renderLink($element);
        }

        $children = $this->renderChildren($element);
        if ($tag === 'p' && trim(strip_tags($children)) === '') {
            return '';
        }

        return sprintf('<%s>%s</%s>', $tag, $children, $tag);
    }

    private function renderLink(Element $element): string
    {
        $safeHref = SafeUrl::sanitize($element->getAttribute('href'), allowAnchor: false);
        $children = $this->renderChildren($element);
        if ($safeHref === null) {
            return $children;
        }

        return sprintf(
            '<a href="%s">%s</a>',
            htmlspecialchars($safeHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            $children,
        );
    }

    private function normalizeTag(string $tag): string
    {
        return self::TAG_ALIASES[$tag] ?? $tag;
    }
}
