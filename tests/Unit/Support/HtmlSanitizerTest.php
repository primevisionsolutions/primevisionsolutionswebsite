<?php

declare(strict_types=1);

namespace App\Tests\Unit\Support;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HtmlSanitizerTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function cases(): iterable
    {
        yield 'texte autorisé' => ['<p>Bonjour <strong>monde</strong></p>', '<p>Bonjour <strong>monde</strong></p>'];
        yield 'script supprimé' => ['<script>alert(1)</script><p>x</p>', '<p>x</p>'];
        yield 'lien javascript' => ['<a href=" JaVaScRiPt:alert(1)">x</a>', '<a>x</a>'];
        yield 'lien protocole relatif' => ['<a href="//evil.com">x</a>', '<a>x</a>'];
        yield 'nouvel onglet sécurisé' => ['<a href="/ok" target="_blank">x</a>', '<a href="/ok" target="_blank" rel="noopener noreferrer">x</a>'];
        yield 'gestionnaire on*' => ['<img src="https://a.fr/i.png" onerror="alert(1)" width="100" height="abc">', '<img src="https://a.fr/i.png" width="100">'];
        yield 'style et classe nettoyée' => ['<div class="a b<>" style="color:red">t</div>', '<div class="a b">t</div>'];
        yield 'balise inconnue déballée' => ['<custom><b>gras</b><iframe src="x"></iframe></custom>', '<b>gras</b>'];
        yield 'commentaire' => ['<!-- c --><p>a</p>', '<p>a</p>'];
        yield 'accents conservés' => ['<p>éàü “guillemets” €</p>', '<p>éàü “guillemets” €</p>'];
    }

    #[DataProvider('cases')]
    public function testClean(string $input, string $expected): void
    {
        self::assertSame($expected, (new HtmlSanitizer())->clean($input));
    }
}
