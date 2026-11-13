<?php

declare(strict_types=1);

namespace App\Tests\Unit\Support;

use App\Support\Lang;
use App\Support\Text;
use PHPUnit\Framework\TestCase;

final class TextTest extends TestCase
{
    public function testLineRemovesLineBreaksAndControlCharacters(): void
    {
        self::assertSame('Jean Dupont', Text::line(" Jean\r\nDupont\x00 "));
        self::assertSame('', Text::line(['tableau']));
    }

    public function testMultilineKeepsLineBreaksAndTruncates(): void
    {
        self::assertSame("a\nb", Text::multiline("a\r\nb", 10));
        self::assertSame('abc…', Text::multiline('abcdef', 3));
    }

    public function testHeaderSafePreventsHeaderInjection(): void
    {
        self::assertSame('a@b.frBcc: x@y.fr', Text::headerSafe("a@b.fr\r\nBcc: x@y.fr"));
    }

    public function testValidators(): void
    {
        self::assertTrue(Text::isEmail('jean@example.com'));
        self::assertFalse(Text::isEmail('jean@'));
        self::assertTrue(Text::isPhone('+33 1 02 03 04 05'));
        self::assertFalse(Text::isPhone('abc'));
    }

    public function testLangFallsBackToFrench(): void
    {
        self::assertSame('en', Lang::from('en')->code);
        self::assertSame('fr', Lang::from('de')->code);
        self::assertSame('Bonjour', Lang::from(null)->pick('Bonjour', 'Hello', 'Ciao'));
    }
}
