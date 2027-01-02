<?php

declare(strict_types=1);

namespace App\Tests\Unit\Content;

use App\Content\Schema\LocalePackLoader;
use App\Shared\Text\FrenchTypography;
use App\Shared\Text\MoneyFormatter;
use App\Shared\Text\ParisDate;
use PHPUnit\Framework\TestCase;

final class EnglishMechanicTest extends TestCase
{
    private string $tempDir = '';

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/pv-pack-' . bin2hex(random_bytes(5));
        mkdir($this->tempDir . '/en', 0777, true);
        file_put_contents($this->tempDir . '/en/accueil.php', "<?php\nreturn ['hero' => ['titre' => 'Delivered English title']];\n");
    }

    protected function tearDown(): void
    {
        @unlink($this->tempDir . '/en/accueil.php');
        @rmdir($this->tempDir . '/en');
        @rmdir($this->tempDir);
    }

    public function testLocalePackLoaderLoadsAndIgnoresFrenchOrMissing(): void
    {
        $loader = new LocalePackLoader($this->tempDir);
        self::assertTrue($loader->has('en', 'accueil.hero.titre'));
        self::assertSame('Delivered English title', $loader->get('en', 'accueil.hero.titre'));
        self::assertFalse($loader->has('en', 'accueil.hero.absent'));
        self::assertFalse($loader->has('fr', 'accueil.hero.titre'));
        self::assertFalse($loader->has('de', 'accueil.hero.titre'));
        self::assertSame([], $loader->loadPage('en', 'missing-page'));
    }

    public function testTypographyDatesAndMoneyFollowLocale(): void
    {
        $typo = new FrenchTypography();
        self::assertSame("Ready\u{00A0}?", $typo->applyForLocale('Ready ?', 'fr'));
        self::assertSame('Ready ?', $typo->applyForLocale('Ready ?', 'en'));

        $dates = new ParisDate();
        self::assertSame("1er\u{00A0}novembre 2026", $dates->toLocalizedDate('2026-11-01 12:00:00', 'fr'));
        self::assertSame('1 November 2026', $dates->toLocalizedDate('2026-11-01 12:00:00', 'en'));
        self::assertSame('', $dates->toLocalizedDate(null, 'en'));

        self::assertSame("1\u{00A0}490\u{00A0}€", MoneyFormatter::euro(1490, 'fr'));
        self::assertSame('€1,490', MoneyFormatter::euro(1490, 'en'));
    }
}
