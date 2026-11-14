<?php

declare(strict_types=1);

namespace App\Tests\Unit\Seo;

use App\Seo\SitemapGenerator;
use PHPUnit\Framework\TestCase;

final class SitemapGeneratorTest extends TestCase
{
    /** @param array<string, mixed> $languages */
    private function generator(array $languages): SitemapGenerator
    {
        return new SitemapGenerator(
            ['site' => 'creation-site-internet'],
            ['/blog' => '2026-01-10', '/creation-site-internet' => '2026-02-01'],
            static fn(): array => [
                'blog' => [['slug' => 'seo-local', 'updated_at' => '2026-03-05 10:00:00', 'date' => '2025-12-01']],
                'reals' => [['slug' => 'atelier', 'date' => '2026-02-20']],
                'jobs' => [],
                'pages' => [['slug' => 'faq', 'updated' => 'pas une date']],
                'authors' => [['slug' => 'jeanne', 'created_at' => '2026-01-02']],
            ],
            static fn(): array => $languages,
            static fn(string $url, string $lang): string => $lang === 'fr' ? $url : $url.'?lang='.$lang,
        );
    }

    public function testSingleLanguageSitemapHasNoHreflang(): void
    {
        $xml = $this->generator(['fr' => []])->xml();

        self::assertStringNotContainsString('xhtml:link', $xml);
        self::assertStringContainsString('<url><loc>https://primevisionsolutions.fr/blog</loc><lastmod>2026-03-05</lastmod></url>', $xml, 'date la plus récente des articles');
        self::assertStringContainsString('<url><loc>https://primevisionsolutions.fr/</loc><lastmod>2026-03-05</lastmod></url>', $xml);
        self::assertStringContainsString('<url><loc>https://primevisionsolutions.fr/creation-site-internet</loc><lastmod>2026-02-01</lastmod></url>', $xml);
        self::assertStringContainsString('<url><loc>https://primevisionsolutions.fr/faq</loc></url>', $xml, 'pas de date inventée');
        self::assertStringContainsString('<url><loc>https://primevisionsolutions.fr/equipe/jeanne</loc><lastmod>2026-01-02</lastmod></url>', $xml);
        self::assertNotFalse(simplexml_load_string($xml));
    }

    public function testMultilingualSitemapListsEveryLanguageWithAlternates(): void
    {
        $xml = $this->generator(['fr' => [], 'en' => []])->xml();

        self::assertStringContainsString('xmlns:xhtml="http://www.w3.org/1999/xhtml"', $xml);
        self::assertStringContainsString('<loc>https://primevisionsolutions.fr/blog/seo-local?lang=en</loc>', $xml);
        self::assertStringContainsString('<xhtml:link rel="alternate" hreflang="x-default" href="https://primevisionsolutions.fr/blog/seo-local"/>', $xml);
        self::assertSame(2 * substr_count($this->generator(['fr' => []])->xml(), '<url>'), substr_count($xml, '<url>'));
    }

    public function testDateHelpers(): void
    {
        self::assertSame('2026-01-02', SitemapGenerator::day(null, 'inconnue', '2026-01-02T08:00:00Z'));
        self::assertSame('', SitemapGenerator::day('', null));
        self::assertSame('2026-05-01', SitemapGenerator::latest('2026-04-30', '', '2026-05-01 00:00:00', '2025-12-31'));
    }
}
