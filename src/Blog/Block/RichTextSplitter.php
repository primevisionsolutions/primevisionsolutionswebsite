<?php

declare(strict_types=1);

namespace App\Blog\Block;

use App\Core\Security\HtmlSanitizer;
use Dom\Element;
use Dom\HTMLDocument;

/**
 * Convertit une zone HTML de l'éditeur en blocs texte typés et inversement.
 */
final class RichTextSplitter
{
    /** @var list<string> */
    private const array BLOCK_CHILDREN = ['p', 'h2', 'h3', 'ul', 'ol', 'blockquote', 'table'];

    public function __construct(
        private readonly HtmlSanitizer $sanitizer,
    ) {
    }

    /**
     * @return list<ArticleBlockInterface>
     */
    public function split(string $rawHtml): array
    {
        $clean = $this->sanitizer->sanitize($this->normalizeUnhandledBlocks($rawHtml));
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
        $this->collectBlocks($body, $blocks);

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

    /**
     * @param list<ArticleBlockInterface> $blocks
     */
    private function collectBlocks(Element $container, array &$blocks): void
    {
        $inlineBuffer = '';
        $owner = $container->ownerDocument;
        foreach ($container->childNodes as $child) {
            if (!$child instanceof Element) {
                $inlineBuffer .= $owner instanceof HTMLDocument ? $owner->saveHtml($child) : '';
                continue;
            }
            $tag = strtolower($child->tagName);
            if ($tag === 'table') {
                $this->flushInlineBuffer($inlineBuffer, $blocks);
                $this->tableElementToBlocks($child, $blocks);
                continue;
            }
            if ($tag === 'blockquote' || $this->containsBlockElement($child)) {
                $this->flushInlineBuffer($inlineBuffer, $blocks);
                $this->collectBlocks($child, $blocks);
                continue;
            }
            if (in_array($tag, self::BLOCK_CHILDREN, true)) {
                $this->flushInlineBuffer($inlineBuffer, $blocks);
                $block = $this->elementToBlock($child);
                if ($block !== null) {
                    $blocks[] = $block;
                }
                continue;
            }
            $inlineBuffer .= $owner instanceof HTMLDocument ? $owner->saveHtml($child) : '';
        }
        $this->flushInlineBuffer($inlineBuffer, $blocks);
    }

    /**
     * @param list<ArticleBlockInterface> $blocks
     */
    private function flushInlineBuffer(string &$buffer, array &$blocks): void
    {
        $trimmed = trim($buffer);
        $buffer = '';
        if ($trimmed !== '' && trim(strip_tags($trimmed)) !== '') {
            $blocks[] = new ParagraphBlock($trimmed);
        }
    }

    /**
     * @param list<ArticleBlockInterface> $blocks
     */
    private function tableElementToBlocks(Element $table, array &$blocks): void
    {
        foreach ($table->getElementsByTagName('tr') as $row) {
            $cells = [];
            foreach ($row->childNodes as $cell) {
                if (!$cell instanceof Element) {
                    continue;
                }
                $cellTag = strtolower($cell->tagName);
                if ($cellTag !== 'th' && $cellTag !== 'td') {
                    continue;
                }
                $text = trim(preg_replace('/\s+/u', ' ', $cell->textContent ?? '') ?? '');
                if ($text !== '') {
                    $cells[] = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                }
            }
            if ($cells !== []) {
                $blocks[] = new ParagraphBlock(implode(' ', $cells));
            }
        }
    }

    private function normalizeUnhandledBlocks(string $rawHtml): string
    {
        $tags = 'h1|h4|h5|h6|pre|dt|dd|dl|section|article|header|footer|aside|main|nav|figure|figcaption|address|details|summary';
        $normalized = (string) preg_replace('#<\s*(?:' . $tags . ')\b[^>]*>#i', '<p>', $rawHtml);
        $normalized = (string) preg_replace('#</\s*(?:' . $tags . ')\s*>#i', '</p>', $normalized);

        return (string) preg_replace('#<\s*hr\b[^>]*/?\s*>#i', '</p><p>', $normalized);
    }

    private function containsBlockElement(Element $element): bool
    {
        foreach ($element->childNodes as $child) {
            if ($child instanceof Element && in_array(strtolower($child->tagName), self::BLOCK_CHILDREN, true)) {
                return true;
            }
        }

        return false;
    }

    private function elementToBlock(Element $element): ?ArticleBlockInterface
    {
        $tag = strtolower($element->tagName);
        if ($tag === 'h2' || $tag === 'h3') {
            $text = trim($element->textContent ?? '');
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
        $owner = $element->ownerDocument;
        if (!$owner instanceof HTMLDocument) {
            return '';
        }
        $html = '';
        foreach ($element->childNodes as $child) {
            $html .= $owner->saveHtml($child);
        }

        return $html;
    }
}
