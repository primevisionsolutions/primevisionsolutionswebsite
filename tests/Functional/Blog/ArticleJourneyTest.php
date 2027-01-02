<?php

declare(strict_types=1);

namespace App\Tests\Functional\Blog;

use App\Blog\Block\ArticleBlockCodec;
use App\Blog\Block\ArticleBlockFactory;
use App\Blog\Block\CalloutBlock;
use App\Blog\Block\RichTextSplitter;
use App\Blog\Command\SeedArticlesCommand;
use App\Blog\Controller\Admin\ArticleController;
use App\Blog\Repository\ArticleChoiceRepository;
use App\Blog\Repository\ArticleRepository;
use App\Blog\Repository\ArticleStatsRepository;
use App\Blog\Repository\ArticleTranslationRepository;
use App\Blog\Repository\PublishedArticleReaderRepository;
use App\Blog\Repository\PublishedArticleRepository;
use App\Blog\Service\ArticleDirectory;
use App\Blog\Service\ArticleKnowledgeSource;
use App\Blog\Service\BlogSitemapProvider;
use App\Blog\Service\ReadingTime;
use App\Blog\Service\RelatedArticles;
use App\Core\Console\ConsoleOutput;
use App\Core\Http\HttpException;
use App\Tests\Functional\AdminFunctionalTestCase;
use InvalidArgumentException;
use Throwable;

/**
 * Suit un article de sa rédaction à sa lecture, avec ses aperçus, ses langues et ses refus.
 */
final class ArticleJourneyTest extends AdminFunctionalTestCase
{
    private const string PREFIX = 'recit-';

    private ?int $mediaId = null;

    protected function setUp(): void
    {
        $this->setUpAdmin();
    }

    protected function tearDown(): void
    {
        $this->db->execute('DELETE FROM article WHERE slug LIKE :s', ['s' => self::PREFIX . '%']);
        $this->db->execute("DELETE FROM redirect WHERE from_path LIKE '/blog/recit-%'");
        if ($this->mediaId !== null) {
            $this->db->execute('DELETE FROM media WHERE id = :id', ['id' => $this->mediaId]);
        }
        $this->tearDownAdmin();
    }

    private function media(): int
    {
        $name = 'test/' . bin2hex(random_bytes(6)) . '.webp';
        $this->db->execute(
            "INSERT INTO media (path, mime, width, height, size, sha256, created_at, updated_at)
             VALUES (:p, 'image/webp', 1200, 800, 10, :h, UTC_TIMESTAMP(), UTC_TIMESTAMP())",
            ['p' => $name, 'h' => hash('sha256', $name)],
        );

        return $this->mediaId = $this->db->lastInsertId();
    }

    private function controller(): ArticleController
    {
        return $this->container->get(ArticleController::class);
    }

    /**
     * @param array<string, mixed> $post
     */
    private function store(array $post): \App\Core\Http\Response
    {
        return $this->controller()->store($this->makeRequest('POST', '/admin/articles/nouveau', [], $post));
    }

    /**
     * @param array<string, mixed> $post
     */
    private function update(int $id, array $post): \App\Core\Http\Response
    {
        return $this->controller()->update($this->makeRequest('POST', "/admin/articles/$id", [], $post), ['id' => (string) $id]);
    }

    /**
     * @param array<string, string> $query
     */
    private function edit(int $id, array $query = []): string
    {
        return $this->controller()->editForm($this->makeRequest('GET', "/admin/articles/$id", $query), ['id' => (string) $id])->content();
    }

    private function idOf(string $slug): int
    {
        return (int) ($this->db->fetchOne('SELECT id FROM article WHERE slug = :s', ['s' => $slug])['id'] ?? 0);
    }

    private function version(int $id): string
    {
        return (string) $this->db->fetchOne('SELECT version FROM article WHERE id = :id', ['id' => $id])['version'];
    }

    private function body(): string
    {
        return (string) json_encode([
            ['type' => 'richtext', 'data' => ['html' => '<p>Chapeau [contact:email]</p><h2>Partie</h2><h3>Détail</h3><ul><li>Un</li></ul><p>Suite</p>']],
            ['type' => 'callout', 'data' => ['title' => 'À retenir', 'text' => 'Texte']],
            ['type' => 'terms', 'data' => ['items' => [['term' => 'Mot', 'description' => 'Sens'], 'abîmé']]],
            ['type' => 'table', 'data' => ['headers' => ['A'], 'rows' => [['1'], 'abîmé', ['']]]],
            ['type' => 'faq', 'data' => ['items' => [['question' => 'Q ?', 'answer' => 'R.']]]],
            ['type' => 'faq', 'data' => ['items' => 'x']],
            ['type' => 'callout', 'data' => 'x'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function fields(string $slug): array
    {
        return [
            'title' => 'Récit complet', 'slug' => "/blog/$slug", 'topic' => 'maint', 'summary' => str_repeat('Résumé. ', 10),
            'seo_title' => 'Titre Google', 'body_json' => $this->body(), 'service_code' => 'maint', 'author_id' => '',
            'related_article_ids' => [], 'is_indexable' => '1',
        ];
    }

    public function testFullArticleJourney(): void
    {
        $slug = self::PREFIX . bin2hex(random_bytes(4));
        $later = self::PREFIX . bin2hex(random_bytes(4));
        $cover = $this->media();
        $seeded = array_map(static fn (array $r): string => (string) $r['id'], $this->db->fetchAll("SELECT id FROM article WHERE status = 'published' ORDER BY id LIMIT 3"));
        $withCover = ['cover_media_id' => (string) $cover, 'cover_alt' => 'Couverture'];

        // Brouillon : visible en aperçu par l'équipe seulement.
        self::assertStringContainsString('saved=saved', $this->store($this->fields($slug) + $withCover)->headers()['Location']);
        $id = $this->idOf($slug);
        self::assertSame(200, $this->get("/blog/$slug")->statusCode());
        self::assertSame(404, $this->get('/blog/inconnu-au-bataillon')->statusCode());

        $scheduled = $this->store(['action' => 'publish', 'published_at' => '2099-01-01T10:00'] + $this->fields($later));
        self::assertStringContainsString('saved=scheduled', $scheduled->headers()['Location']);

        $publish = ['locale' => 'fr', 'action' => 'publish', 'related_article_ids' => [...$seeded, (string) $id]] + $this->fields($slug) + $withCover;
        self::assertStringContainsString('saved=online', $this->update($id, ['version' => $this->version($id)] + $publish)->headers()['Location']);
        self::assertStringContainsString('saved=saved', $this->update($id, ['version' => $this->version($id)] + $publish)->headers()['Location']);
        self::assertStringContainsString('saved=scheduled', $this->update($id, ['version' => $this->version($id), 'published_at' => '2099-01-01T10:00'] + $publish)->headers()['Location']);
        $this->update($id, ['version' => $this->version($id), 'published_at' => '2026-01-01T10:00'] + $publish);
        self::assertSame(409, $this->update($id, ['version' => '1'] + $publish)->statusCode());

        foreach (['online', 'scheduled', 'offline', 'saved', 'rien'] as $toast) {
            $this->edit($id, ['saved' => $toast]);
        }
        $this->edit($id, ['supprimer' => '1']);

        // Traduction anglaise, sans corps envoyé : l'ancien est conservé.
        $this->edit($id, ['lang' => 'en']);
        $en = ['locale' => 'en', 'version' => $this->version($id), 'title' => 'Story', 'cover_alt' => 'Cover'];
        self::assertSame(302, $this->update($id, $en)->statusCode());
        self::assertSame(409, $this->update($id, ['version' => '1'] + $en)->statusCode());
        self::assertSame(422, $this->update($id, ['locale' => 'en', 'version' => $this->version($id), 'title' => ''])->statusCode());
        $this->edit($id, ['lang' => 'en']);
        $this->edit($id, ['lang' => 'it']);
        for ($i = 0; $i < 22; $i++) {
            $this->update($id, ['version' => $this->version($id)] + $en);
        }
        self::assertLessThanOrEqual(20, (int) $this->db->fetchOne("SELECT COUNT(*) c FROM article_revision WHERE article_id = :id AND locale = 'en'", ['id' => $id])['c']);

        // Lecture publique, listes et sources.
        $page = $this->get("/blog/$slug");
        self::assertSame(200, $page->statusCode());
        self::assertStringContainsString('Titre Google', $page->content());
        self::assertStringContainsString($slug, $this->get('/blog')->content());
        self::assertNotSame([], $this->container->get(ArticleDirectory::class)->cards('it'));
        $article = $this->container->get(ArticleRepository::class)->findBySlug($slug);
        self::assertNotNull($article);
        self::assertCount(3, $this->container->get(RelatedArticles::class)->forArticle($article, 'fr'));
        self::assertNotSame([], iterator_to_array($this->container->get(BlogSitemapProvider::class)->entries(), false));
        self::assertGreaterThan(0, $this->container->get(ArticleStatsRepository::class)->countPublished());
        self::assertNotSame([], iterator_to_array($this->container->get(ArticleKnowledgeSource::class)->documents('fr'), false));
        self::assertCount(1, $this->container->get(PublishedArticleReaderRepository::class)->findPublishedByIds([(int) $seeded[0], (int) $seeded[1]], 'en', 1));
        self::assertSame([], $this->container->get(PublishedArticleReaderRepository::class)->findPublishedByIds([], 'fr'));
        $published = $this->container->get(PublishedArticleRepository::class);
        self::assertSame([], $published->findTranslations([], 'fr'));
        self::assertSame([], $published->findIdsBySlugs([]));
        self::assertNotSame([], $published->findTranslations([$id, (int) $seeded[0]], 'en'));

        $index = fn (array $query): string => $this->controller()->index($this->makeRequest('GET', '/admin/articles', $query))->content();
        foreach (['draft', 'scheduled', 'published'] as $status) {
            $index(['status' => $status]);
        }
        self::assertStringContainsString($slug, $index(['q' => $slug, 'topic' => 'maint']));

        // Changement d'adresse puis retrait.
        $renamed = self::PREFIX . bin2hex(random_bytes(4));
        $move = ['version' => $this->version($id), 'slug' => $renamed] + $publish;
        self::assertSame(302, $this->update($id, $move)->statusCode());
        self::assertNotNull($this->db->fetchOne('SELECT 1 FROM redirect WHERE from_path = :p', ['p' => "/blog/$slug"]));
        $off = ['action' => 'unpublish', 'slug' => $renamed] + $publish;
        self::assertStringContainsString('saved=offline', $this->update($id, ['version' => $this->version($id)] + $off)->headers()['Location']);
        self::assertStringContainsString('saved=saved', $this->update($id, ['version' => $this->version($id)] + $off)->headers()['Location']);

        // Refus.
        $long = str_repeat('a', 300);
        $bad = [
            'title' => $long, 'seo_title' => $long, 'summary' => $long, 'cover_alt' => $long, 'slug' => '!!', 'service_code' => 'x',
            'author_id' => '999999', 'action' => 'publish', 'published_at' => 'pas une date', 'cover_media_id' => '999999',
            'related_article_ids' => 'x',
        ];
        self::assertSame(422, $this->store($bad)->statusCode());
        self::assertSame(422, $this->update($id, ['locale' => 'fr', 'version' => $this->version($id)] + $bad)->statusCode());
        self::assertSame(422, $this->store(['slug' => $later] + $this->fields($later))->statusCode());
        self::assertSame(422, $this->store(['cover_alt' => ''] + $withCover + $this->fields(self::PREFIX . 'sans-texte'))->statusCode());
        self::assertSame(422, $this->store(['title' => str_repeat('tres long ', 30), 'slug' => ''] + $this->fields('x'))->statusCode());
        self::assertSame(422, $this->store(['body_json' => '{'] + $this->fields(self::PREFIX . 'abime'))->statusCode());
        self::assertSame(422, $this->update($id, ['locale' => 'fr', 'version' => $this->version($id), 'body_json' => '[5]'] + $this->fields($renamed))->statusCode());

        // Conseils de référencement et titres de repli.
        foreach ([['seo_title' => str_repeat('t', 70)], ['summary' => str_repeat('r', 170)], ['summary' => 'court'], ['is_indexable' => '']] as $case) {
            self::assertSame(422, $this->store($case + ['service_code' => 'x'] + $this->fields(self::PREFIX . 'conseil'))->statusCode());
        }
        $this->db->execute("DELETE FROM article_translation WHERE article_id = :id AND locale = 'en'", ['id' => $id]);
        $this->edit($id, ['lang' => 'en']);

        foreach (['999999999', 'x'] as $unknown) {
            try {
                $this->controller()->editForm($this->makeRequest('GET', '/admin/articles/x'), ['id' => $unknown]);
                self::fail('Article inconnu attendu.');
            } catch (HttpException $exception) {
                self::assertSame(404, $exception->statusCode());
            }
        }

        // Colonne abîmée : l'article reste lisible.
        $this->db->execute("UPDATE article SET related_article_ids = '5' WHERE id = :id", ['id' => $id]);
        self::assertSame(200, $this->get("/blog/$renamed")->statusCode());
    }

    public function testDraftsStayPrivateForVisitors(): void
    {
        $slug = self::PREFIX . bin2hex(random_bytes(4));
        $this->store($this->fields($slug));
        $this->bootKernel();

        self::assertSame(404, $this->get("/blog/$slug")->statusCode());
    }

    public function testFallbacksOfThePublicPage(): void
    {
        $slug = self::PREFIX . bin2hex(random_bytes(4));
        $this->store(['action' => 'publish', 'published_at' => '2026-01-01T10:00', 'body_json' => '[{"type":"callout","data":{"title":"a"}}]'] + $this->fields($slug));
        $id = $this->idOf($slug);
        self::assertSame(200, $this->get("/blog/$slug")->statusCode());
        foreach (["service_code = ''", "service_code = 'zzz'"] as $change) {
            $this->db->execute("UPDATE article SET $change, related_article_ids = '' WHERE id = :id", ['id' => $id]);
            self::assertSame(200, $this->get("/blog/$slug")->statusCode());
        }

        $repository = $this->container->get(ArticleRepository::class);
        self::assertSame(count($repository->paginate('', 'maint', '', 1, 100)), $repository->countFiltered('', 'maint', ''));

        // Un texte anglais sans version française reste utilisé ; sans aucun texte, l'article disparaît.
        $published = $this->container->get(PublishedArticleRepository::class);
        $this->db->execute("UPDATE article_translation SET locale = 'en' WHERE article_id = :id", ['id' => $id]);
        self::assertArrayHasKey($id, $published->findTranslations([$id], 'en'));
        $this->db->execute('DELETE FROM article_translation WHERE article_id = :id', ['id' => $id]);
        self::assertSame(404, $this->get("/blog/$slug")->statusCode());
        iterator_to_array($this->container->get(BlogSitemapProvider::class)->entries(), false);

        $this->container->get(ArticleTranslationRepository::class)->pruneRevisions($id, 'it');

        // Aucun autre article en ligne : pas de suggestion.
        $article = $repository->findById($id);
        self::assertNotNull($article);
        $online = array_column($this->db->fetchAll("SELECT id FROM article WHERE status = 'published'"), 'id');
        $this->db->execute("UPDATE article SET status = 'draft'");
        try {
            self::assertSame([], $this->container->get(RelatedArticles::class)->forArticle($article, 'fr'));
        } finally {
            $this->db->execute("UPDATE article SET status = 'published' WHERE id IN (" . implode(',', array_map(intval(...), $online)) . ')');
        }

        $short = self::PREFIX . 'court-' . bin2hex(random_bytes(4));
        self::assertSame(302, $this->store(['title' => $short, 'slug' => ''] + $this->fields('x'))->statusCode());
        self::assertGreaterThan(0, $this->idOf($short));
    }

    public function testEditorContentIsSplitIntoBlocks(): void
    {
        $splitter = $this->container->get(RichTextSplitter::class);
        $blocks = $splitter->split(
            '<h1>Titre</h1><blockquote>Cité <strong>fort</strong><p>dedans</p></blockquote><hr>'
            . '<table><tr> <th>A</th> <td> </td> </tr><tr></tr></table><ul>texte<li></li></ul><ul><p>perdu</p></ul><h2> </h2><p> </p>',
        );
        self::assertNotSame([], $blocks);
        self::assertSame([], $splitter->split('<script>x</script>'));
        self::assertSame('', $splitter->join([new CalloutBlock('t', 'x')]));

        $codec = $this->container->get(ArticleBlockCodec::class);
        self::assertSame([], $codec->decodeStored(''));
        self::assertSame([], $codec->decodeStored('5'));
        self::assertSame([], $codec->decodeStored('[5]'));
        $this->expectException(InvalidArgumentException::class);
        $this->container->get(ArticleBlockFactory::class)->build('inconnu', []);
    }

    public function testSmallServices(): void
    {
        self::assertSame(1, $this->container->get(ReadingTime::class)->fromBlocks([]));
        $choices = $this->container->get(ArticleChoiceRepository::class);
        $ids = array_map(static fn (array $r): int => (int) $r['id'], $this->db->fetchAll('SELECT id FROM article ORDER BY id LIMIT 5'));
        self::assertCount(3, $choices->filterExistingIds([...$ids, 999999]));
    }

    public function testSeedCommandRestoresArticlesAndCleansUpOnFailure(): void
    {
        $this->db->execute('DELETE FROM article');
        $command = $this->container->get(SeedArticlesCommand::class);
        self::assertSame('app:seed:articles', $command->name());
        self::assertNotSame('', $command->description());
        $covers = (int) $this->db->fetchOne('SELECT COUNT(*) c FROM media')['c'];

        ob_start();
        try {
            $this->db->execute('RENAME TABLE article_translation TO article_translation_absente');
            try {
                $command->run([], new ConsoleOutput());
                self::fail('Le semis devait échouer.');
            } catch (Throwable $exception) {
                self::assertStringContainsString('article_translation', $exception->getMessage());
            } finally {
                $this->db->execute('RENAME TABLE article_translation_absente TO article_translation');
            }
            self::assertSame($covers, (int) $this->db->fetchOne('SELECT COUNT(*) c FROM media')['c']);
            self::assertSame(0, $command->run([], new ConsoleOutput()));
            self::assertSame(0, $command->run([], new ConsoleOutput()));
        } finally {
            ob_end_clean();
        }
        self::assertSame(10, (int) $this->db->fetchOne('SELECT COUNT(*) c FROM article')['c']);
    }
}
