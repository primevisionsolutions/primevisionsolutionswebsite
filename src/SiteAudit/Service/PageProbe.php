<?php

declare(strict_types=1);

namespace App\SiteAudit\Service;

use App\SiteAudit\Contract\PageSnapshot;
use App\SiteAudit\Dto\FetchResult;
use App\SiteAudit\Http\AuditFetchException;
use App\SiteAudit\Http\SafeHttpFetcher;
use App\SiteAudit\Http\UrlNormalizer;
use Throwable;

/**
 * Charge la page cible puis effectue trois vérifications rapides : robots.txt, sitemap.xml et redirection HTTP.
 */
final class PageProbe
{
    private const int PAGE_TIMEOUT = 7;
    private const int PAGE_MAX_BYTES = 1572864;
    private const int PAGE_MAX_REDIRECTS = 4;
    private const int AUX_TIMEOUT = 2;
    private const int AUX_MAX_BYTES = 131072;

    public function __construct(
        private readonly UrlNormalizer $normalizer,
        private readonly SafeHttpFetcher $fetcher,
        private readonly PageDocumentFactory $documents,
    ) {
    }

    public function probe(string $rawUrl): PageSnapshot
    {
        $target = $this->normalizer->normalize($rawUrl);
        $page = $this->fetchMainPage($target);
        $this->assertHtmlResponse($page);

        $parts = parse_url($page->finalUrl);
        $scheme = strtolower((string) ($parts['scheme'] ?? $target['scheme']));
        $host = strtolower((string) ($parts['host'] ?? $target['host']));
        $origin = $scheme . '://' . $host;

        $robotsTxt = $this->fetchRobotsTxt($origin);
        $hasSitemap = $this->hasSitemapDirective($robotsTxt) || $this->probeSitemapXml($origin);
        $httpRedirectsToHttps = $scheme === 'https' && $this->checkHttpRedirectsToHttps($host);
        $document = $this->documents->parse($page->body, $robotsTxt);

        return new PageSnapshot(
            url: $page->finalUrl,
            statusCode: $page->statusCode,
            headers: $page->headers,
            html: $page->body,
            size: $page->size,
            responseTime: $page->responseTime,
            redirects: $page->redirects,
            document: $document,
            hasSitemap: $hasSitemap,
            httpRedirectsToHttps: $httpRedirectsToHttps,
        );
    }

    /**
     * @param array{url: string, host: string, scheme: string, port: int, explicitScheme: bool} $target
     */
    private function fetchMainPage(array $target): FetchResult
    {
        try {
            return $this->fetcher->get($target['url'], self::PAGE_TIMEOUT, self::PAGE_MAX_BYTES, self::PAGE_MAX_REDIRECTS);
        } catch (AuditFetchException $exception) {
            if (!$target['explicitScheme'] && $target['scheme'] === 'https' && $exception->errorKey === 'injoignable') {
                $httpUrl = 'http://' . substr($target['url'], strlen('https://'));

                return $this->fetcher->get($httpUrl, self::PAGE_TIMEOUT, self::PAGE_MAX_BYTES, self::PAGE_MAX_REDIRECTS);
            }
            throw $exception;
        }
    }

    private function assertHtmlResponse(FetchResult $page): void
    {
        if ($page->statusCode < 200 || $page->statusCode >= 400 || trim($page->body) === '') {
            throw new AuditFetchException('non_html');
        }

        $contentType = strtolower($page->header('content-type'));
        if ($contentType !== '' && !str_contains($contentType, 'html') && !str_contains($contentType, 'xhtml')) {
            throw new AuditFetchException('non_html');
        }
    }

    private function fetchRobotsTxt(string $origin): string
    {
        try {
            $result = $this->fetcher->get($origin . '/robots.txt', self::AUX_TIMEOUT, self::AUX_MAX_BYTES, 2);

            return ($result->statusCode >= 200 && $result->statusCode < 300) ? $result->body : '';
        } catch (Throwable) {
            return '';
        }
    }

    private function hasSitemapDirective(string $robotsTxt): bool
    {
        return $robotsTxt !== '' && preg_match('/^\s*sitemap\s*:\s*https?:\/\//im', $robotsTxt) === 1;
    }

    private function probeSitemapXml(string $origin): bool
    {
        try {
            $result = $this->fetcher->get($origin . '/sitemap.xml', self::AUX_TIMEOUT, self::AUX_MAX_BYTES, 2);
            if ($result->statusCode < 200 || $result->statusCode >= 300) {
                return false;
            }

            return preg_match('/<(urlset|sitemapindex)\b/i', $result->body) === 1;
        } catch (Throwable) {
            return false;
        }
    }

    private function checkHttpRedirectsToHttps(string $host): bool
    {
        try {
            $result = $this->fetcher->get('http://' . $host . '/', self::AUX_TIMEOUT, 4096, 3);

            return str_starts_with(strtolower($result->finalUrl), 'https://');
        } catch (Throwable) {
            return false;
        }
    }
}
