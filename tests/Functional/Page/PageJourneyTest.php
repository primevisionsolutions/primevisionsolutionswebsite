<?php

declare(strict_types=1);

namespace App\Tests\Functional\Page;

use App\ClientLogo\Contract\ClientLogoReaderInterface;
use App\ClientLogo\Entity\ClientLogo;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\HttpException;
use App\Core\Http\Response;
use App\Core\Routing\RouteCollector;
use App\Page\Controller\Admin\CustomPageController;
use App\Page\Controller\Site\HomeController;
use App\Page\Controller\Site\LegalController;
use App\Page\Controller\Site\ServiceController;
use App\Page\Controller\Site\ServicesController;
use App\Page\Service\CustomPageKnowledgeSource;
use App\Page\Service\CustomPageViewFactory;
use App\Page\Service\Navigation;
use App\Page\Service\PageSitemapProvider;
use App\Page\Service\ReservedPageSlugs;
use App\Page\Service\SiteErrorPage;
use App\Page\View\SiteViewHelper;
use App\Settings\Enum\SettingKey;
use App\Settings\Service\Settings;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Suit une page libre de sa rédaction à sa lecture, puis les pages du site dans leurs cas limites.
 */
final class PageJourneyTest extends AdminFunctionalTestCase
{
    private string $prefix = '';

    /** @var array<string, string|bool> */
    private array $settingsToRestore = [];

    /** @var list<int> */
    private array $mediaIds = [];

    protected function setUp(): void
    {
        $this->setUpAdmin();
        $this->prefix = 'essai-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        $this->db->execute('DELETE FROM custom_page WHERE slug LIKE :s', ['s' => $this->prefix . '%']);
        $this->db->execute('DELETE FROM redirect WHERE from_path LIKE :s', ['s' => '/' . $this->prefix . '%']);
        foreach ($this->mediaIds as $id) {
            $this->db->execute('DELETE FROM media WHERE id = :id', ['id' => $id]);
        }
        foreach ($this->settingsToRestore as $key => $value) {
            $this->container->get(Settings::class)->set(SettingKey::from($key), $value);
        }
        $this->tearDownAdmin();
    }

    private function setting(SettingKey $key, bool $value): void
    {
        $settings = $this->container->get(Settings::class);
        $this->settingsToRestore[$key->value] ??= $settings->get($key);
        $settings->set($key, $value);
    }

    /**
     * @param array<string, string> $post
     */
    private function store(array $post): int
    {
        $response = $this->container->get(CustomPageController::class)
            ->store($this->makeRequest('POST', '/admin/pages/nouveau', [], $post));

        return $response->statusCode();
    }

    /** @return array{id: int, version: int} */
    private function row(string $slug): array
    {
        $row = $this->db->fetchOne('SELECT id, version FROM custom_page WHERE slug = :s', ['s' => $slug]);
        self::assertNotNull($row);

        return ['id' => (int) $row['id'], 'version' => (int) $row['version']];
    }

    /**
     * @param array<string, string> $post
     */
    private function update(string $slug, array $post, ?int $version = null): Response
    {
        $row = $this->row($slug);

        return $this->container->get(CustomPageController::class)->update(
            $this->makeRequest('POST', '/admin/pages/' . $row['id'], [], $post + ['version' => (string) ($version ?? $row['version'])]),
            ['id' => (string) $row['id']],
        );
    }

    public function testRefusedInput(): void
    {
        $slug = $this->prefix . '-a';
        self::assertSame(422, $this->store([
            'title' => str_repeat('a', 300),
            'seo_title' => str_repeat('a', 300),
            'summary' => str_repeat('a', 1000),
            'slug' => '!!!',
            'published_at' => 'demain',
        ]));
        self::assertSame(422, $this->store(['title' => 'Contact', 'slug' => 'contact']));
        self::assertSame(302, $this->store(['title' => 'Essai', 'slug' => $slug]));
        self::assertSame(422, $this->store(['title' => 'Essai', 'slug' => $slug]));
        self::assertSame(422, $this->store(['title' => '[prix:inconnu]', 'slug' => $this->prefix . '-b']));

        self::assertSame(422, $this->update($slug, ['title' => 'x', 'slug' => $slug, 'body_html' => '<p>[prix:inconnu]</p>'])->statusCode());
        self::assertSame(409, $this->update($slug, ['title' => 'x', 'slug' => $slug], 99)->statusCode());
        self::assertSame(409, $this->update($slug, ['locale' => 'en', 'title' => 'x'], 99)->statusCode());
        self::assertSame(422, $this->update($slug, ['title' => '', 'slug' => $slug])->statusCode());
        self::assertSame(422, $this->update($slug, ['locale' => 'en', 'title' => str_repeat('a', 300)])->statusCode());

        $controller = $this->container->get(CustomPageController::class);
        foreach (['0', 'abc', '999999999'] as $id) {
            try {
                $controller->editForm($this->makeRequest('GET', "/admin/pages/$id"), ['id' => $id]);
                self::fail('Une page inconnue ne doit pas s’ouvrir.');
            } catch (HttpException $exception) {
                self::assertSame(404, $exception->statusCode());
            }
        }
    }

    public function testPublicationJourney(): void
    {
        $slug = $this->prefix . '-page';
        // Sans adresse saisie, elle est tirée du titre et coupée à la longueur permise.
        self::assertSame(302, $this->store(['title' => $this->prefix . ' ' . str_repeat('mot ', 50)]));
        self::assertSame(302, $this->store(['title' => str_replace('-', '', $this->prefix) . str_repeat('a', 200)]));
        $this->db->execute('DELETE FROM custom_page WHERE slug LIKE :s', ['s' => str_replace('-', '', $this->prefix) . '%']);

        self::assertSame(302, $this->store(['title' => 'Essai', 'slug' => $slug, 'action' => 'save']));
        $controller = $this->container->get(CustomPageController::class);
        $id = (string) $this->row($slug)['id'];

        $base = ['title' => 'Essai', 'slug' => $slug, 'is_indexable' => '1'];
        $location = fn (array $post): string => (string) $this->update($slug, $post + $base)->headers()['Location'];
        self::assertStringEndsWith('scheduled', $location(['action' => 'publish', 'published_at' => '2999-01-01T10:00']));
        self::assertStringEndsWith('saved', $location(['action' => 'unpublish']));
        self::assertStringEndsWith('online', $location(['action' => 'publish', 'body_html' => '<p>Texte [contact:email]</p>', 'summary' => 'Résumé']));
        self::assertStringEndsWith('saved', $location(['action' => 'publish']));
        self::assertStringEndsWith('saved', $location(['action' => 'save']));

        // Traduction sans titre : le titre français sert de titre d'écran.
        self::assertSame(302, $this->update($slug, ['locale' => 'en', 'title' => 'Trial'])->statusCode());
        self::assertSame(422, $this->update($slug, ['locale' => 'en', 'title' => ''])->statusCode());

        $advice = [
            ['seo_title' => str_repeat('a', 70)],
            ['summary' => str_repeat('a', 170)],
            ['summary' => str_repeat('a', 100)],
            ['summary' => 'court'],
            ['is_indexable' => '0'],
        ];
        foreach ($advice as $post) {
            // Le titre trop long fait revenir l'écran d'édition avec son conseil.
            self::assertSame(422, $this->update($slug, $post + ['title' => '', 'slug' => $slug] + ($post['is_indexable'] ?? '' ? [] : ['is_indexable' => '1']))->statusCode());
        }

        foreach (['online', 'scheduled', 'offline', 'saved', 'x'] as $toast) {
            $this->assertHtmlOk($controller->editForm($this->makeRequest('GET', "/admin/pages/$id", ['saved' => $toast, 'lang' => 'en']), ['id' => $id]));
        }
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/pages', ['status' => 'published', 'q' => $slug])));
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/pages', ['status' => 'zz', 'saved' => 'deleted', 'page' => '9'])));

        // Lecture publique.
        self::assertNotNull($this->container->get(CustomPageViewFactory::class)->create($slug, 'en'));
        $entries = iterator_to_array($this->container->get(PageSitemapProvider::class)->entries(), false);
        self::assertNotEmpty($entries);
        $documents = iterator_to_array($this->container->get(CustomPageKnowledgeSource::class)->documents('fr'), false);
        self::assertContains('/' . $slug, array_map(static fn ($document): string => $document->url, $documents));

        self::assertStringEndsWith('offline', $location(['action' => 'unpublish']));
        // Une page déjà lue qui change d'adresse laisse une redirection.
        $this->update($slug, ['action' => 'save', 'slug' => $slug . '-bis'] + $base);
        self::assertNotNull($this->db->fetchOne('SELECT 1 AS ok FROM redirect WHERE from_path = :p', ['p' => '/' . $slug]));
        $slug .= '-bis';
        self::assertSame(302, $this->update($slug, ['action' => 'delete'])->statusCode());
    }

    public function testUnknownPublicPageAndReservedAddresses(): void
    {
        try {
            $this->container->get(CustomPageViewFactory::class)->create($this->prefix . '-absente', 'fr');
            self::fail('Une page absente ne doit pas se lire.');
        } catch (HttpException $exception) {
            self::assertSame(404, $exception->statusCode());
        }

        $reserved = $this->container->get(ReservedPageSlugs::class);
        self::assertTrue($reserved->isReserved(' / '));
        self::assertTrue($reserved->isReserved('.well-known-essai'));
        self::assertTrue($reserved->isReserved('admin'));
        self::assertFalse($reserved->isReserved($this->prefix));
        // Le début d'une adresse existante est aussi réservé.
        $routes = new RouteCollector();
        $routes->add('essai', ['GET'], '/rubrique/fiche', [self::class, 'setUp']);
        self::assertTrue((new ReservedPageSlugs($routes))->isReserved('rubrique'));
        self::assertFalse($reserved->hasRoute('route_absente'));

        $functions = $this->container->get(SiteViewHelper::class)->functions();
        self::assertSame([], $functions['site_words']('  '));
        self::assertSame('', $functions['site_html']('  '));

        $error = $this->container->get(SiteErrorPage::class);
        self::assertStringContainsString('<html', $error->render($this->makeRequest('GET', '/absente'), 404));
        self::assertStringContainsString('<html', $error->render($this->makeRequest('GET', '/erreur'), 500));

        $service = $this->container->get(ServiceController::class);
        self::assertSame(404, $service->show($this->makeRequest('GET', '/' . $this->prefix))->statusCode());
    }

    public function testPagesFallBackWhenContentIsMissing(): void
    {
        $empty = new class () implements ContentReaderInterface {
            public function text(string $key, ?string $locale = null): string
            {
                return '';
            }

            public function html(string $key, ?string $locale = null): string
            {
                return '';
            }

            public function items(string $key, ?string $locale = null): array
            {
                return [['lien' => 'pas un lien'], ['lien' => ['label' => '', 'url' => '/x']], ['lien' => ['label' => 'Bon', 'url' => 'javascript:x']]];
            }

            public function flag(string $key): bool
            {
                return false;
            }

            public function section(string $page, string $section, ?string $locale = null): array
            {
                return [];
            }
        };

        $media = [];
        foreach (['a', 'b'] as $name) {
            $hash = hash('sha256', $this->prefix . $name);
            $this->db->execute(
                'INSERT INTO media (path, mime, width, height, size, sha256, created_at, updated_at)
                 VALUES (:path, :mime, 2000, 100, 10, :sha, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
                ['path' => "essai/$hash.png", 'mime' => 'image/png', 'sha' => $hash],
            );
            $media[] = (int) $this->db->fetchOne('SELECT id FROM media WHERE sha256 = :s', ['s' => $hash])['id'];
        }
        $this->mediaIds = $media;

        $urls = [null, '', 'pas une adresse', 'http://moi:secret@exemple.test', 'ftp://exemple.test', 'https://exemple.test'];
        $logos = [new ClientLogo(1, 'Sans image', null, null, 1, true, 1, '', '')];
        foreach ($urls as $index => $url) {
            $logos[] = new ClientLogo($index + 2, 'Client', $media[$index % 2], $url, $index, true, 1, '', '');
        }
        $this->setting(SettingKey::LinksClientLogos, true);
        $this->setting(SettingKey::ChatbotEnabled, true);

        $render = function (array $visible) use ($empty): void {
            $this->bootKernel();
            $this->container->factory(ContentReaderInterface::class, static fn () => $empty);
            $this->container->factory(ClientLogoReaderInterface::class, static fn () => new class ($visible) implements ClientLogoReaderInterface {
                public function __construct(private readonly array $logos)
                {
                }

                public function listVisible(): array
                {
                    return $this->logos;
                }
            });
            $this->assertHtmlOk($this->container->get(HomeController::class)->index($this->makeRequest('GET', '/')));
        };

        $render([]);
        $render($logos);

        $this->assertHtmlOk($this->container->get(ServicesController::class)->index($this->makeRequest('GET', '/services')));
        $this->assertHtmlOk($this->container->get(ServiceController::class)->show($this->makeRequest('GET', '/creation-site-web')));
        $this->assertHtmlOk($this->container->get(LegalController::class)->privacy($this->makeRequest('GET', '/confidentialite')));

        $navigation = $this->container->get(Navigation::class);
        $navigation->headerPanels();
        $navigation->mobileItems();
        self::assertNotNull($navigation->footerColumns());
    }
}
