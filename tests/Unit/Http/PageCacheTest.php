<?php

declare(strict_types=1);

namespace App\Tests\Unit\Http;

use App\Http\Cache\HeaderState;
use App\Http\Cache\PageCache;
use App\Http\Request;
use PHPUnit\Framework\TestCase;

final class PageCacheTest extends TestCase
{
    private string $dir;
    private bool $sessionActive = false;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/pvs-cache-'.bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.'/*') ?: []);
        rmdir($this->dir);
    }

    private function cache(): PageCache
    {
        $state = new class ($this) implements HeaderState {
            public function __construct(private readonly PageCacheTest $test) {}

            public function status(): int
            {
                return 200;
            }

            public function headers(): array
            {
                return [];
            }

            public function sessionActive(): bool
            {
                return $this->test->sessionActive();
            }

            public function headersSent(): bool
            {
                return false;
            }
        };

        return new PageCache($this->dir, $state, static fn(): bool => true, [], 'pvs_auth', 'pv_lang');
    }

    public function sessionActive(): bool
    {
        return $this->sessionActive;
    }

    /**
     * @param array<string, string> $cookies
     * @param array<string, mixed>  $server
     */
    private static function get(string $path, array $cookies = [], array $server = []): Request
    {
        return new Request('GET', $path, [], [], $cookies, $server);
    }

    public function testAnonymousPageIsCachedAndRevalidated(): void
    {
        $first = $this->cache()->store(self::get('/tarifs'), 'tarifs', '<p>Tarifs</p>');
        self::assertSame('public, max-age=300', $first->header('Cache-Control'));
        $etag = $first->header('ETag');
        self::assertNotSame('', $etag);

        $hit = $this->cache()->lookup(self::get('/tarifs'), 'tarifs');
        self::assertNotNull($hit);
        self::assertSame('<p>Tarifs</p>', $hit->body());

        $revalidated = $this->cache()->lookup(self::get('/tarifs', [], ['HTTP_IF_NONE_MATCH' => $etag]), 'tarifs');
        self::assertSame(304, $revalidated?->status());
    }

    public function testAdministratorCookieDisablesThePublicCache(): void
    {
        $response = $this->cache()->store(self::get('/tarifs', ['pvs_auth' => 'session-admin']), 'tarifs', '<p>Barre admin</p>');

        self::assertSame('no-store', $response->header('Cache-Control'));
        self::assertNull($this->cache()->lookup(self::get('/tarifs'), 'tarifs'), 'rien n’a été écrit dans le cache serveur');
    }

    public function testSessionsDynamicPagesAndQueryStringsAreNeverCached(): void
    {
        self::assertSame('no-store', $this->cache()->store(self::get('/contact'), 'contact', 'x')->header('Cache-Control'));
        self::assertSame('no-store', $this->cache()->store(new Request('GET', '/tarifs?x=1', ['x' => '1'], [], [], ['QUERY_STRING' => 'x=1']), 'tarifs', 'x')->header('Cache-Control'));
        $this->sessionActive = true;
        self::assertSame('no-store', $this->cache()->store(self::get('/tarifs'), 'tarifs', 'x')->header('Cache-Control'));
    }

    public function testResponseHeadersAreKeptForCachedFeeds(): void
    {
        $this->cache()->store(self::get('/sitemap.xml'), 'sitemap', '<urlset/>', ['Content-Type' => 'application/xml; charset=UTF-8']);
        $hit = $this->cache()->lookup(self::get('/sitemap.xml'), 'sitemap');

        self::assertSame('application/xml; charset=UTF-8', $hit?->header('Content-Type'));
        self::assertSame('no-store, private, max-age=0', $this->cache()->store(self::get('/blog/x'), 'article', 'x', ['Cache-Control' => 'no-store, private, max-age=0'])->header('Cache-Control'));
    }
}
