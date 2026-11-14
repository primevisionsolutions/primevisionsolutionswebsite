<?php

declare(strict_types=1);

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Nettoyage du HTML saisi dans l'administration (articles, pages, offres…) : seules les balises et attributs
 * sûrs sont conservés (pas de script, iframe, gestionnaire on*, ni lien javascript:).
 */
final class HtmlSanitizer
{
    /** Balises autorisées => attributs autorisés en plus de « class ». */
    private const ALLOWED = [
        'p' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => [], 'li' => [], 'strong' => [], 'b' => [], 'em' => [],
        'i' => [], 'u' => [], 's' => [], 'br' => [], 'hr' => [], 'blockquote' => [], 'code' => [], 'pre' => [], 'div' => [],
        'span' => [], 'table' => [], 'caption' => [], 'thead' => [], 'tbody' => [], 'tr' => [],
        'td' => ['colspan', 'rowspan'], 'th' => ['scope', 'colspan', 'rowspan'],
        'a' => ['href', 'target', 'rel'], 'img' => ['src', 'alt', 'width', 'height'],
    ];

    /** Balises supprimées avec tout leur contenu. */
    private const DROPPED = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'link', 'meta', 'svg', 'math', 'template', 'noscript',
        'textarea', 'title', 'xmp', 'base', 'applet', 'frame', 'frameset', 'portal',
    ];

    public function clean(string $html): string
    {
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><div id="r">'.$html.'</div>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('r');
        if ($root === null) {
            return '';
        }
        $this->cleanChildren($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $document->saveHTML($child);
        }

        return trim($out);
    }

    private function cleanChildren(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (in_array($child->nodeType, [XML_COMMENT_NODE, XML_PI_NODE, XML_CDATA_SECTION_NODE], true)) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->nodeName);
            if (in_array($tag, self::DROPPED, true)) {
                $node->removeChild($child);
                continue;
            }
            $this->cleanChildren($child);
            if (!isset(self::ALLOWED[$tag])) { // balise inconnue : son contenu (déjà nettoyé) est conservé
                while ($child->firstChild !== null) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            $this->cleanAttributes($child, self::ALLOWED[$tag]);
            if ($tag === 'a' && $child->getAttribute('target') === '_blank') {
                $child->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }

    /** @param list<string> $allowed */
    private function cleanAttributes(DOMElement $element, array $allowed): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->name);
            $value = trim((string) $attribute->value);
            $keep = $name === 'class' || in_array($name, $allowed, true);
            if ($keep && $name === 'class') {
                $class = trim((string) preg_replace('/[^A-Za-z0-9 _-]+/', '', $value));
                if ($class === '' || strlen($class) > 120) {
                    $keep = false;
                } elseif ($class !== $value) {
                    $element->setAttribute('class', $class);
                }
            }
            if ($keep && ($name === 'href' || $name === 'src')) {
                // http(s)://, mailto:, tel:, #ancre ou chemin local commençant par un seul « / » (bloque //evil.com et /\evil.com)
                $compact = (string) preg_replace('/[\x00-\x20\x7F]+/', '', $value);
                $keep = (bool) preg_match('#^(?:https?://|mailto:|tel:|/(?![/\\\\])|\#)#i', $compact);
            }
            if ($keep && in_array($name, ['colspan', 'rowspan', 'width', 'height'], true) && !preg_match('/^\d{1,4}$/', $value)) {
                $keep = false;
            }
            if (!$keep) {
                $element->removeAttribute($attribute->name);
            }
        }
    }
}
