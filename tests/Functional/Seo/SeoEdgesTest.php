<?php

declare(strict_types=1);

namespace App\Tests\Functional\Seo;

use App\Core\Config\Config;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Routing\UrlGenerator;
use App\Localization\Contract\LocaleProviderInterface;
use App\Seo\Contract\ContentSchemasInterface;
use App\Seo\Contract\PageSchemasInterface;
use App\Seo\Contract\SitemapEntry;
use App\Seo\Contract\SitemapProviderInterface;
use App\Seo\Controller\Site\SitemapController;
use App\Seo\Middleware\RedirectMiddleware;
use App\Seo\Repository\RedirectRepository;
use App\Seo\Service\CanonicalUrl;
use App\Seo\Service\HreflangBuilder;
use App\Seo\Service\RedirectRecorder;
use App\Seo\StructuredData\JobPostingSchema;
use App\Seo\StructuredData\PostalAddressSchema;
use App\Seo\StructuredData\ServiceSchema;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Tests\Functional\FunctionalTestCase;

/**
 * Vérifie les redirections, les adresses par langue et les données structurées dans leurs cas limites.
 */
final class SeoEdgesTest extends FunctionalTestCase
{
    private string $prefix = '';

    protected function setUp(): void
    {
        $this->bootKernel();
        $this->prefix = '/essai-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        $this->db->execute('DELETE FROM redirect WHERE from_path LIKE :p', ['p' => $this->prefix . '%']);
    }

    private function visit(string $path): string
    {
        $request = new Request('GET', $path, [], [], [], ['host' => 'localhost'], [], '', '127.0.0.1', false);
        $response = $this->container->get(RedirectMiddleware::class)->process($request, static fn (): Response => Response::html('suite'));

        return $response->statusCode() . ' ' . ($response->headers()['Location'] ?? '');
    }

    public function testRedirections(): void
    {
        $recorder = $this->container->get(RedirectRecorder::class);
        $recorder->record('', '/x');
        $recorder->record($this->prefix, $this->prefix . '/');
        $recorder->removeFromPath('  ');
        $recorder->record($this->prefix . '-a', $this->prefix . '-b', 302);

        self::assertSame('302 ' . $this->prefix . '-b', $this->visit($this->prefix . '-a'));
        self::assertSame('301 /', $this->visit('/index.php'));
        $this->visit('/assets/x');
        $this->visit('/media/../x');
        $this->visit('//ailleurs.test');
        $this->visit('relatif');

        $repository = $this->container->get(RedirectRepository::class);
        self::assertNotNull($repository->findByFromPath($this->prefix . '-a'));

        // Une boucle est ignorée.
        $repository->upsert($this->prefix . '-c', $this->prefix . '-d', 301);
        $repository->upsert($this->prefix . '-d', $this->prefix . '-c', 301);
        self::assertSame('200 ', $this->visit($this->prefix . '-c'));

        $recorder->removeFromPath($this->prefix . '-a');
        self::assertNull($repository->findByFromPath($this->prefix . '-a'));
    }

    public function testAddressesAndSchemas(): void
    {
        $canonical = $this->container->get(CanonicalUrl::class);
        self::assertSame('https://ailleurs.test/x', $canonical->absolute('https://ailleurs.test/x'));
        self::assertSame('https://ailleurs.test/x', $canonical->forPath('https://ailleurs.test/x', 'en'));

        $locales = $this->createStub(LocaleProviderInterface::class);
        $all = $this->container->get(LocaleProviderInterface::class)->all();
        $locales->method('active')->willReturn($all);
        $locales->method('indexable')->willReturn($all);
        $locales->method('default')->willReturn($this->container->get(LocaleProviderInterface::class)->default());
        $locales->method('current')->willReturn('fr');
        $hreflang = new HreflangBuilder($locales, new CanonicalUrl($this->container->get(Config::class), $locales));
        self::assertNotEmpty($hreflang->forPath('/contact'));

        $provider = new class () implements SitemapProviderInterface {
            public function entries(): iterable
            {
                yield new SitemapEntry('site_blog_index', [], null);
            }
        };
        $sitemap = new SitemapController([$provider], $this->container->get(UrlGenerator::class), $canonical, $hreflang);
        self::assertStringContainsString('xhtml:link', $sitemap->show()->content());

        $job = new JobPostingSchema('/u', '/', 'Titre', 'd', '2027-01-01', 'ref', 'inconnu', new PostalAddressSchema('', ''));
        self::assertArrayNotHasKey('employmentType', $job->toArray());
        foreach (['cdi', 'cdd', 'stage'] as $type) {
            $schema = new JobPostingSchema('/u', '/', 'Titre', 'd', '2027-01-01', 'ref', $type, new PostalAddressSchema('', ''));
            self::assertArrayHasKey('employmentType', $schema->toArray());
        }
        self::assertArrayNotHasKey('hasOfferCatalog', (new ServiceSchema('/u', 'n', 'd', []))->toArray());

        $this->container->get(ContentSchemasInterface::class)->blogPosting('/blog/x', 'Titre', '2027-01-01', '', 'résumé', '2027-01-01', 'Camille');

        $settings = $this->container->get(SettingsInterface::class);
        $before = (bool) $settings->get(SettingKey::SeoLocalAddress);
        $settings->set(SettingKey::SeoLocalAddress, false);
        self::assertNotEmpty($this->container->get(PageSchemasInterface::class)->organization());
        $settings->set(SettingKey::SeoLocalAddress, true);
        $facebook = (string) $settings->get(SettingKey::SocialFacebook);
        $settings->set(SettingKey::SocialFacebook, 'https://facebook.com/essai');
        self::assertNotEmpty($this->container->get(PageSchemasInterface::class)->organization());
        $settings->set(SettingKey::SeoLocalAddress, $before);
        $settings->set(SettingKey::SocialFacebook, $facebook);
    }
}
