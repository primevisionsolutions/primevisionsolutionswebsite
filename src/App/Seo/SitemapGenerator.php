<?php

declare(strict_types=1);

namespace App\Seo;

use Closure;

/**
 * Sitemap XML (/sitemap.xml).
 *
 * - Ne liste que les langues activées ET autorisées à l'indexation.
 * - N'émet aucune balise xhtml:link hreflang (ni x-default) lorsqu'une seule langue est indexable.
 * - Utilise les vraies dates de modification (updated_at / updated / date), jamais la date du jour ni la date
 *   des fichiers (uniformisée par le déploiement SFTP).
 */
final class SitemapGenerator
{
    public const BASE_URL = 'https://primevisionsolutions.fr';

    private const STATIC_PATHS = [
        '/', '/services', '/tarifs', '/simulateur', '/audit-gratuit', '/demo-ia', '/configurateur-style',
        '/simulateur-mobile', '/realisations', '/carrieres', '/blog', '/about', '/contact', '/mentions-legales',
        '/confidentialite',
    ];

    /**
     * @param array<string, string> $serviceSlugs       code service => slug de sa page
     * @param array<string, mixed>  $editorialDates     chemin => date éditoriale (config/sitemap-dates.php)
     * @param Closure(): array{blog: array<mixed>, reals: array<mixed>, jobs: array<mixed>, pages: array<mixed>, authors: array<mixed>} $content
     * @param Closure(): array<string, mixed> $indexableLanguages code langue => réglages
     * @param Closure(string, string): string $canonicalForLang   URL canonique d'une page dans une langue
     */
    public function __construct(
        private readonly array $serviceSlugs,
        private readonly array $editorialDates,
        private readonly Closure $content,
        private readonly Closure $indexableLanguages,
        private readonly Closure $canonicalForLang,
    ) {}

    /** Première date valide (AAAA-MM-JJ) parmi les candidates, ou chaîne vide. */
    public static function day(?string ...$candidates): string
    {
        foreach ($candidates as $candidate) {
            if ($candidate !== null && preg_match('/^(\d{4}-\d{2}-\d{2})/', trim($candidate), $m)) {
                return $m[1];
            }
        }

        return '';
    }

    /** Date la plus récente parmi les candidates, ou chaîne vide. */
    public static function latest(string ...$dates): string
    {
        $best = '';
        foreach ($dates as $date) {
            $day = self::day($date);
            if ($day !== '' && ($best === '' || strcmp($day, $best) > 0)) {
                $best = $day;
            }
        }

        return $best;
    }

    public function xml(): string
    {
        $content = ($this->content)();
        $languages = array_keys(($this->indexableLanguages)());
        $multiLang = count($languages) > 1;

        $entries = [];
        $latest = ['blog' => '', 'reals' => '', 'jobs' => ''];
        foreach ([
            'blog' => ['/blog/', ['updated_at', 'updated', 'date', '_updated_at']],
            'reals' => ['/realisations/', ['updated_at', 'date', '_updated_at']],
            'jobs' => ['/carrieres/', ['updated_at', 'published_at']],
            'pages' => ['/', ['updated_at', 'updated', '_updated_at']],
            'authors' => ['/equipe/', ['updated_at', 'created_at']],
        ] as $type => [$prefix, $dateFields]) {
            foreach ($content[$type] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $day = self::day(...array_map(static fn(string $f): string => self::text($item[$f] ?? ''), $dateFields));
                $entries[] = [self::BASE_URL.$prefix.self::text($item['slug'] ?? ''), $day];
                if (isset($latest[$type])) {
                    $latest[$type] = self::latest($latest[$type], $day);
                }
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"'.($multiLang ? ' xmlns:xhtml="http://www.w3.org/1999/xhtml"' : '').'>'."\n";
        foreach ([...self::STATIC_PATHS, ...array_map(static fn(string $slug): string => '/'.$slug, array_values($this->serviceSlugs))] as $path) {
            $lastmod = isset($this->editorialDates[$path]) ? self::day(self::text($this->editorialDates[$path])) : '';
            $lastmod = match ($path) {
                '/' => self::latest($lastmod, $latest['reals'], $latest['blog']),
                '/blog' => self::latest($lastmod, $latest['blog']),
                '/realisations' => self::latest($lastmod, $latest['reals']),
                '/carrieres' => self::latest($lastmod, $latest['jobs']),
                default => $lastmod,
            };
            $xml .= $this->urlGroup(self::BASE_URL.$path, $lastmod, $languages);
        }
        foreach ($entries as [$loc, $lastmod]) {
            $xml .= $this->urlGroup($loc, $lastmod, $languages);
        }

        return $xml.'</urlset>'."\n";
    }

    /**
     * Une entrée <url> (une langue indexable) ou une entrée par langue avec ses alternatives hreflang.
     *
     * @param list<string> $languages
     */
    private function urlGroup(string $loc, string $lastmod, array $languages): string
    {
        if (count($languages) <= 1) {
            return '  <url><loc>'.self::x($loc).'</loc>'.($lastmod !== '' ? '<lastmod>'.self::x($lastmod).'</lastmod>' : '').'</url>'."\n";
        }

        $links = '';
        foreach ($languages as $code) {
            $links .= "\n".'    <xhtml:link rel="alternate" hreflang="'.self::x($code).'" href="'.self::x(($this->canonicalForLang)($loc, $code)).'"/>';
        }
        $links .= "\n".'    <xhtml:link rel="alternate" hreflang="x-default" href="'.self::x($loc).'"/>';

        $out = '';
        foreach ($languages as $code) {
            $out .= '  <url>'."\n"
                .'    <loc>'.self::x(($this->canonicalForLang)($loc, $code)).'</loc>'
                .($lastmod !== '' ? "\n".'    <lastmod>'.self::x($lastmod).'</lastmod>' : '')
                .$links."\n"
                .'  </url>'."\n";
        }

        return $out;
    }

    private static function x(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
