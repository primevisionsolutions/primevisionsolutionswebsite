<?php

declare(strict_types=1);

namespace App\Blog\Block;

use App\Core\Security\HtmlSanitizer;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;

/**
 * Convertit une zone HTML de l'éditeur en blocs texte typés et inversement.
 */
final class RichTextSplitter
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer,
    ) {
    }

    /**
     * @return list<ArticleBlockInterface>
     */
    public function split(string $rawHtml): array
    {
        $clean = $this->sanitizer->sanitize($rawHtml);
        if (trim($clean) === '') {
            return [];
        }

        $wrapped = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $clean . '</body></html>';
        $document = HTMLDocument::createFromString($wrapped, LIBXML_NOERROR);
        $body = $document->body;
        if ($body === null) {
            return [];
        }

        $blocks = [];
        foreach ($body->childNodes as $child) {
            if (!$child instanceof Element) {
                continue;
            }
            $block = $this->elementToBlock($child);
            if ($block !== null) {
                $blocks[] = $block;
            }
        }

        return $blocks;
    }

    /**
     * @param list<ArticleBlockInterface> $blocks
     */
    public function join(array $blocks): string
    {
        $html = '';
        foreach ($blocks as $block) {
            $html .= match (true) {
                $block instanceof ParagraphBlock => '<p>' . $block->html . '</p>',
                $block instanceof Heading2Block => '<h2>' . htmlspecialchars($block->text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h2>',
                $block instanceof Heading3Block => '<h3>' . htmlspecialchars($block->text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h3>',
                $block instanceof ListBlock => '<ul>' . implode('', array_map(
                    static fn (string $item): string => '<li>' . $item . '</li>',
                    $block->items,
                )) . '</ul>',
                default => '',
            };
        }

        return $html;
    }

    private function elementToBlock(Element $element): ?ArticleBlockInterface
    {
        $tag = strtolower($element->tagName);
        if ($tag === 'h2' || $tag === 'h3') {
            $text = trim($element->textContent);
            if ($text === '') {
                return null;
            }

            return $tag === 'h2' ? new Heading2Block($text) : new Heading3Block($text);
        }

        if ($tag === 'ul' || $tag === 'ol') {
            return $this->listElementToBlock($element);
        }

        $inner = trim($this->innerHtml($element));

        return $inner !== '' ? new ParagraphBlock($inner) : null;
    }

    private function listElementToBlock(Element $list): ?ListBlock
    {
        $items = [];
        foreach ($list->childNodes as $child) {
            if (!$child instanceof Element || strtolower($child->tagName) !== 'li') {
                continue;
            }
            $itemHtml = trim($this->innerHtml($child));
            if ($itemHtml !== '') {
                $items[] = $itemHtml;
            }
        }

        return $items !== [] ? new ListBlock($items) : null;
    }

    private function innerHtml(Element $element): string
    {
        $html = '';
        foreach ($element->childNodes as $child) {
            $html .= $element->ownerDocument->saveHtml($child);
        }

        return $html;
    }
}
