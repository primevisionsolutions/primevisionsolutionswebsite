<?php

declare(strict_types=1);

namespace App\Tests\Functional\Portfolio;

use App\Core\Console\ConsoleOutput;
use App\Core\Http\HttpException;
use App\Portfolio\Command\SeedProjectsCommand;
use App\Portfolio\Controller\Admin\ProjectController;
use App\Portfolio\Form\ProjectForm;
use App\Portfolio\Repository\ProjectRepository;
use App\Portfolio\Repository\ProjectStatsRepository;
use App\Portfolio\Repository\PublishedProjectRepository;
use App\Portfolio\Service\ProjectDirectory;
use App\Portfolio\Service\ProjectViewFactory;
use App\Settings\Enum\SettingKey;
use App\Settings\Service\Settings;
use App\Portfolio\Service\PortfolioSitemapProvider;
use App\Portfolio\Service\ProjectKnowledgeSource;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Parcourt une réalisation de sa saisie complète à son affichage public, en trois langues.
 */
final class ProjectJourneyTest extends AdminFunctionalTestCase
{
    private const string PREFIX = 'parcours-';

    /** @var list<int> */
    private array $mediaIds = [];

    protected function setUp(): void
    {
        $this->setUpAdmin();
    }

    protected function tearDown(): void
    {
        $this->db->execute('DELETE FROM project WHERE slug LIKE :s', ['s' => self::PREFIX . '%']);
        $this->db->execute("DELETE FROM redirect WHERE from_path LIKE '/realisations/parcours-%'");
        foreach ($this->mediaIds as $id) {
            $this->db->execute('DELETE FROM media WHERE id = :id', ['id' => $id]);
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

        return $this->mediaIds[] = $this->db->lastInsertId();
    }

    private function controller(): ProjectController
    {
        return $this->container->get(ProjectController::class);
    }

    /**
     * @param array<string, mixed> $post
     */
    private function store(array $post): \App\Core\Http\Response
    {
        return $this->controller()->store($this->makeRequest('POST', '/admin/realisations/nouveau', [], $post));
    }

    /**
     * @param array<string, mixed> $post
     */
    private function update(int $id, array $post): \App\Core\Http\Response
    {
        return $this->controller()->update($this->makeRequest('POST', "/admin/realisations/$id", [], $post), ['id' => (string) $id]);
    }

    private function edit(int $id, array $query = []): string
    {
        return $this->controller()->editForm($this->makeRequest('GET', "/admin/realisations/$id", $query), ['id' => (string) $id])->content();
    }

    private function idOf(string $slug): int
    {
        return (int) ($this->db->fetchOne('SELECT id FROM project WHERE slug = :s', ['s' => $slug])['id'] ?? 0);
    }

    private function version(int $id): string
    {
        return (string) $this->db->fetchOne('SELECT version FROM project WHERE id = :id', ['id' => $id])['version'];
    }

    /**
     * @return array<string, mixed>
     */
    private function fields(string $slug, int $cover, int $second): array
    {
        return [
            'name' => 'Parcours', 'title' => 'Titre du parcours', 'slug' => "/realisations/$slug", 'kind' => 'prototype',
            'service_code' => 'web', 'year' => '2026', 'position' => '3', 'sector' => 'Artisan', 'duration' => '4 semaines',
            'summary' => str_repeat('Résumé utile. ', 5), 'card_text' => 'Phrase de carte', 'seo_title' => 'Titre Google',
            'context_html' => '<p>Contexte</p><script>x</script>', 'approach_html' => '<p>Démarche</p>',
            'approach_points' => ['Point', '', 5], 'solution_titles' => ['Bloc', ''], 'solution_texts' => ['Texte', ''],
            'contents' => ['Maquettes'], 'disclaimer' => 'Projet de démonstration.', 'cover_media_id' => (string) $cover,
            'cover_alt' => 'Couverture', 'gallery_media_ids' => [(string) $cover, (string) $second, 'x'],
            'gallery_alts' => [$cover => 'Une', $second => 'Deux', 'z' => 'ignorée'], 'technologies_text' => 'PHP, MySQL, PHP, ',
            'related_article_ids' => [], 'related_project_ids' => [], 'is_indexable' => '1',
        ];
    }

    public function testFullProjectJourney(): void
    {
        $first = self::PREFIX . bin2hex(random_bytes(4));
        $second = self::PREFIX . bin2hex(random_bytes(4));
        [$cover, $other] = [$this->media(), $this->media()];
        $missing = 999999;

        // Programmée, puis en ligne.
        $scheduled = $this->store(['action' => 'publish', 'published_at' => '2099-01-01T10:00'] + $this->fields($second, $cover, $other));
        self::assertStringContainsString('saved=scheduled', $scheduled->headers()['Location']);
        $online = $this->store(['action' => 'publish'] + $this->fields($first, $cover, $other));
        self::assertStringContainsString('saved=online', $online->headers()['Location']);
        $id = $this->idOf($first);
        $otherId = $this->idOf($second);

        foreach (['online', 'scheduled', 'offline', 'saved', 'rien'] as $toast) {
            $this->edit($id, ['saved' => $toast]);
        }
        self::assertStringContainsString('Titre du parcours', $this->edit($id, ['supprimer' => '1']));
        $this->edit($id, ['lang' => 'en']);

        $index = fn (array $query): string => $this->controller()->index($this->makeRequest('GET', '/admin/realisations', $query))->content();
        self::assertStringContainsString($first, $index(['q' => 'Parcours', 'status' => 'published']));
        self::assertStringContainsString($second, $index(['status' => 'scheduled']));
        $index(['status' => 'draft']);
        $index(['status' => 'inconnu', 'saved' => 'deleted', 'page' => '99']);

        // Traduction anglaise : seuls les textes changent.
        $en = [
            'locale' => 'en', 'version' => $this->version($id), 'name' => 'Journey', 'title' => '', 'summary' => 'Short',
            'gallery_alts' => [$cover => 'One'], 'cover_alt' => 'Cover',
        ];
        self::assertSame(302, $this->update($id, $en)->statusCode());
        self::assertSame(409, $this->update($id, ['version' => '1'] + $en)->statusCode());
        $this->edit($id, ['lang' => 'en']);
        $this->edit($id, ['lang' => 'it']);

        // Pages publiques.
        $this->db->execute('UPDATE project SET related_project_ids = :r WHERE id = :id', ['r' => "[$id,$otherId]", 'id' => $id]);
        $page = $this->get("/realisations/$first");
        self::assertSame(200, $page->statusCode());
        self::assertStringContainsString('Titre du parcours', $page->content());
        self::assertStringContainsString($first, $this->get('/realisations')->content());
        $entries = iterator_to_array($this->container->get(PortfolioSitemapProvider::class)->entries(), false);
        self::assertNotSame([], $entries);
        self::assertGreaterThan(0, $this->container->get(ProjectStatsRepository::class)->countPublished());
        foreach (['fr', 'en', 'it'] as $locale) {
            self::assertNotSame([], iterator_to_array($this->container->get(ProjectKnowledgeSource::class)->documents($locale), false));
        }

        // Changement d'adresse : l'ancienne redirige.
        $renamed = self::PREFIX . bin2hex(random_bytes(4));
        $update = ['locale' => 'fr', 'version' => $this->version($id), 'action' => 'publish'] + $this->fields($renamed, $cover, $other);
        self::assertStringContainsString('saved=saved', $this->update($id, $update)->headers()['Location']);
        self::assertNotNull($this->db->fetchOne('SELECT 1 FROM redirect WHERE from_path = :p', ['p' => "/realisations/$first"]));
        self::assertSame(409, $this->update($id, ['version' => '1'] + $update)->statusCode());
        $linked = ['version' => $this->version($id), 'related_project_ids' => [(string) $otherId, '999999', (string) $id]];
        self::assertSame(302, $this->update($id, $linked + $update)->statusCode());
        $off = ['action' => 'unpublish', 'version' => $this->version($id)] + $update;
        self::assertStringContainsString('saved=offline', $this->update($id, $off)->headers()['Location']);
        $again = ['action' => 'unpublish', 'version' => $this->version($id)] + $update;
        self::assertStringContainsString('saved=saved', $this->update($id, $again)->headers()['Location']);
        $back = ['action' => 'publish', 'version' => $this->version($id)] + $update;
        self::assertStringContainsString('saved=online', $this->update($id, $back)->headers()['Location']);
        $later = ['action' => 'save', 'version' => $this->version($id)] + $update;
        self::assertStringContainsString('saved=saved', $this->update($id, $later)->headers()['Location']);

        // Refus.
        $long = str_repeat('a', 1100);
        $bad = [
            'name' => $long, 'title' => $long, 'sector' => $long, 'duration' => $long, 'summary' => $long, 'card_text' => $long,
            'seo_title' => $long, 'disclaimer' => $long, 'cover_alt' => $long, 'technologies_text' => implode(',', array_map(fn ($i) => $long . $i, range(1, 25))),
            'approach_points' => array_fill(0, 25, $long), 'contents' => array_fill(0, 25, $long),
            'solution_titles' => array_fill(0, 12, $long), 'solution_texts' => array_fill(0, 12, $long),
            'gallery_media_ids' => array_map('strval', range($missing, $missing + 13)), 'gallery_alts' => [1 => $long],
            'slug' => '!!', 'kind' => 'x', 'service_code' => 'x', 'year' => '1', 'position' => '999999', 'demo_key' => 'A B',
            'action' => 'publish', 'published_at' => 'pas une date', 'cover_media_id' => (string) $missing,
        ];
        self::assertSame(422, $this->store($bad)->statusCode());
        self::assertSame(422, $this->update($id, ['locale' => 'fr', 'version' => $this->version($id)] + $bad)->statusCode());
        $noAlt = ['cover_alt' => '', 'slug' => $second] + $this->fields($second, $cover, $other);
        self::assertSame(422, $this->store($noAlt)->statusCode());
        self::assertSame(422, $this->store(['action' => 'publish', 'disclaimer' => ''] + $this->fields(self::PREFIX . 'sans-mention', $cover, $other))->statusCode());
        $token = ['name' => '[prix:inconnu]'] + $this->fields(self::PREFIX . 'jeton', $cover, $other);
        self::assertSame(422, $this->store($token)->statusCode());
        $longText = ['solution_titles' => ['Bloc'], 'solution_texts' => [str_repeat('t', 1001)]] + $this->fields(self::PREFIX . 'bloc', $cover, $other);
        self::assertSame(422, $this->store($longText)->statusCode());
        self::assertSame(422, $this->update($id, ['locale' => 'fr', 'version' => $this->version($id), 'slug' => $renamed] + $token)->statusCode());

        // Saisies mal formées, slug déduit d'un titre très long, conseils Google.
        $odd = [
            'name' => str_repeat('tres long ', 30), 'approach_points' => 'x', 'solution_titles' => 'x', 'gallery_media_ids' => 'x',
            'gallery_alts' => 'x', 'related_project_ids' => 'x',
        ];
        self::assertSame(422, $this->store($odd)->statusCode());
        foreach ([['is_indexable' => ''], ['seo_title' => str_repeat('t', 70)], ['seo_title' => '', 'title' => 't', 'summary' => str_repeat('r', 170)], ['seo_title' => 'ok', 'summary' => 'court']] as $case) {
            self::assertSame(422, $this->store($case + ['kind' => 'x'] + $this->fields(self::PREFIX . 'conseil', $cover, $other))->statusCode());
        }
        foreach (['999999999', 'x'] as $unknown) {
            try {
                $this->controller()->editForm($this->makeRequest('GET', '/admin/realisations/x'), ['id' => $unknown]);
                self::fail('Réalisation inconnue attendue.');
            } catch (HttpException $exception) {
                self::assertSame(404, $exception->statusCode());
            }
        }
        self::assertSame(404, $this->get('/realisations/inconnue')->statusCode());
        // Média supprimé après coup : ignoré partout.
        $this->db->execute('DELETE FROM media WHERE id = :id', ['id' => $other]);
        $this->edit($id);
        self::assertSame(200, $this->get("/realisations/$renamed")->statusCode());
        $this->db->execute("UPDATE project_translation SET name = '', title = '' WHERE project_id = :id", ['id' => $id]);
        self::assertStringContainsString($renamed, $this->edit($id, ['lang' => 'it']));
        self::assertSame('fr', $this->container->get(ProjectForm::class)->resolveLocale('xx'));
    }

    public function testTranslationsFallbacksAndDamagedColumns(): void
    {
        $slug = self::PREFIX . bin2hex(random_bytes(4));
        [$cover, $other] = [$this->media(), $this->media()];
        $this->store(['action' => 'publish', 'seo_title' => ''] + $this->fields($slug, $cover, $other));
        $id = $this->idOf($slug);
        $this->update($id, ['locale' => 'en', 'version' => $this->version($id), 'name' => 'Journey', 'seo_title' => 'SEO']);

        $published = $this->container->get(PublishedProjectRepository::class);
        self::assertSame([], $published->findTranslations([], 'fr'));
        self::assertSame('SEO', $published->findTranslations([$id], 'en')[$id]->seoTitle);
        self::assertSame('Parcours', $published->findTranslations([$id], 'it')[$id]->name);
        self::assertNull($published->findTranslations([$id], 'fr')[$id]->seoTitle);
        $this->update($id, ['locale' => 'it', 'version' => $this->version($id), 'name' => 'Percorso']);
        self::assertNull($published->findTranslations([$id], 'it')[$id]->seoTitle);
        self::assertNotSame([], $this->container->get(ProjectDirectory::class)->cards('en'));
        $view = $this->container->get(ProjectViewFactory::class)->create($slug, 'it');
        self::assertSame('Une', $view->galleryImages[0]['alt']);

        // Liens croisés : trois projets choisis, puis aucun quand le réglage les coupe.
        $chosen = array_map(static fn (array $row): int => (int) $row['id'], $this->db->fetchAll('SELECT id FROM project WHERE demo_key IS NOT NULL ORDER BY id LIMIT 3'));
        $this->db->execute('UPDATE project SET related_project_ids = :r WHERE id = :id', ['r' => json_encode($chosen), 'id' => $id]);
        self::assertCount(3, $this->container->get(ProjectViewFactory::class)->create($slug)->relatedProjects);
        $settings = $this->container->get(Settings::class);
        $settings->set(SettingKey::LinksRelatedProjects, false);
        $settings->set(SettingKey::LinksRelatedArticles, false);
        try {
            $view = $this->container->get(ProjectViewFactory::class)->create($slug);
            self::assertSame([], $view->relatedProjects);
            self::assertSame([], $view->relatedArticles);
        } finally {
            $settings->set(SettingKey::LinksRelatedProjects, true);
            $settings->set(SettingKey::LinksRelatedArticles, true);
        }

        // Colonnes abîmées : la page reste lisible.
        $this->db->execute("UPDATE project SET gallery_json = '5', technologies_json = '5', is_indexable = 0 WHERE id = :id", ['id' => $id]);
        $this->db->execute("UPDATE project_translation SET solution_json = '[5]', contents_json = '5' WHERE project_id = :id", ['id' => $id]);
        self::assertSame(200, $this->get("/realisations/$slug")->statusCode());
        $this->db->execute("UPDATE project_translation SET solution_json = '5' WHERE project_id = :id", ['id' => $id]);
        self::assertSame(200, $this->get("/realisations/$slug")->statusCode());
        $paths = array_map(static fn (object $e): string => (string) json_encode($e), iterator_to_array($this->container->get(PortfolioSitemapProvider::class)->entries(), false));
        self::assertStringNotContainsString($slug, implode(' ', $paths));

        $this->db->execute('DELETE FROM project_translation WHERE project_id = :id', ['id' => $id]);
        self::assertSame(404, $this->get("/realisations/$slug")->statusCode());
        self::assertNotSame([], iterator_to_array($this->container->get(PortfolioSitemapProvider::class)->entries(), false));

        $repository = $this->container->get(ProjectRepository::class);
        self::assertCount(3, $repository->filterExistingIds(array_merge($chosen, [$id])));

        // Moins de quatre projets en ligne : tous les autres sont proposés.
        $online = array_column($this->db->fetchAll("SELECT id FROM project WHERE status = 'published'"), 'id');
        $this->db->execute("UPDATE project SET status = 'draft'");
        try {
            $this->db->execute("UPDATE project SET status = 'published' WHERE id IN (" . (int) $chosen[0] . ', ' . (int) $chosen[1] . ')');
            $first = (string) $this->db->fetchOne('SELECT slug FROM project WHERE id = :id', ['id' => $chosen[0]])['slug'];
            self::assertCount(1, $this->container->get(ProjectViewFactory::class)->create($first)->relatedProjects);
        } finally {
            $this->db->execute("UPDATE project SET status = 'published' WHERE id IN (" . implode(',', array_map(intval(...), $online)) . ')');
        }
    }

    public function testSeedCommandRestoresAndLinksTheDemonstrations(): void
    {
        $this->db->execute('DELETE FROM project WHERE demo_key IN (\'autocare-connect\', \'atelier-nova\', \'restopilot\', \'mediflow\')');
        ob_start();
        try {
            $command = $this->container->get(SeedProjectsCommand::class);
            self::assertSame('app:seed:projects', $command->name());
            self::assertNotSame('', $command->description());
            self::assertSame(0, $command->run([], new ConsoleOutput()));
            self::assertSame(0, $command->run([], new ConsoleOutput()));

            // Article absent : la commande le signale et continue.
            $this->db->execute("UPDATE article SET slug = 'absent-le-temps-du-test' WHERE slug = 'application-sur-mesure-entreprise'");
            try {
                $this->db->execute("UPDATE project SET related_article_ids = '[]' WHERE demo_key = 'restopilot'");
                self::assertSame(0, $command->run([], new ConsoleOutput()));
            } finally {
                $this->db->execute("UPDATE article SET slug = 'application-sur-mesure-entreprise' WHERE slug = 'absent-le-temps-du-test'");
                $command->run([], new ConsoleOutput());
            }
        } finally {
            ob_end_clean();
        }
        $slugs = $this->db->fetchAll('SELECT slug FROM project WHERE demo_key IS NOT NULL');
        self::assertCount(4, $slugs);
        foreach ($slugs as $row) {
            self::assertSame(200, $this->get('/realisations/' . $row['slug'])->statusCode());
        }
    }
}
