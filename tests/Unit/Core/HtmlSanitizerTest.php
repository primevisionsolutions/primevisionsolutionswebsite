<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core;

use App\Core\Security\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie le nettoyage HTML par liste blanche contre XSS, SVG, balises mal fermées et alias.
 */
final class HtmlSanitizerTest extends TestCase
{
    private HtmlSanitizer $sanitizer;

    protected function setUp(): void
    {
        $this->sanitizer = new HtmlSanitizer();
    }

    public function testStripsScriptsEventHandlersJavascriptLinksAndSvg(): void
    {
        $dirty = '<p>Texte</p>'
            . '<script>alert(1)</script>'
            . '<style>body{display:none}</style>'
            . '<p onclick="evil()" onmouseover="x">Sûr</p>'
            . '<a href="javascript:alert(2)">Lien piégé</a>'
            . '<svg onload="alert(3)"><circle r="5"></circle></svg>'
            . '<img src="x" onerror="alert(4)">';

        $clean = $this->sanitizer->sanitize($dirty);

        self::assertStringContainsString('<p>Texte</p>', $clean);
        self::assertStringContainsString('<p>Sûr</p>', $clean);
        self::assertStringNotContainsString('<script', $clean);
        self::assertStringNotContainsString('alert(1)', $clean);
        self::assertStringNotContainsString('<style', $clean);
        self::assertStringNotContainsString('onclick', $clean);
        self::assertStringNotContainsString('onerror', $clean);
        self::assertStringNotContainsString('onload', $clean);
        self::assertStringNotContainsString('javascript:', $clean);
        self::assertStringNotContainsString('<svg', $clean);
        self::assertStringNotContainsString('<img', $clean);
    }

    public function testNormalizesAliasesAndFixesMalformedTagsAndSafeLinks(): void
    {
        $html = '<b>Gras</b> <i>Italique</i> <div><p>Imbriqué</div>'
            . '<p><a href="https://example.com" title="x">Ok</a> <a href="/contact">Local</a></p>';

        $clean = $this->sanitizer->sanitize($html);

        self::assertStringContainsString('<strong>Gras</strong>', $clean);
        self::assertStringContainsString('<em>Italique</em>', $clean);
        self::assertStringContainsString('href="https://example.com"', $clean);
        self::assertStringContainsString('href="/contact"', $clean);
        self::assertStringNotContainsString('title="x"', $clean);
    }
}
