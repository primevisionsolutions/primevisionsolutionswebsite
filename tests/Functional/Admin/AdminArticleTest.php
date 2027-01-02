<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Blog\Controller\Admin\ArticleController;
use App\Core\Http\HttpException;
use App\Core\Security\AccountRole;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Vérifie le CRUD dashboard des articles (création, édition, publication, suppression, droits et CSRF).
 */
final class AdminArticleTest extends AdminFunctionalTestCase
{
    /** @var list<string> */
    private array $slugsToClean = [];

    protected function setUp(): void
    {
        $this->setUpAdmin();
    }

    protected function tearDown(): void
    {
        foreach ($this->slugsToClean as $slug) {
            $this->db->execute('DELETE FROM article WHERE slug = :s', ['s' => $slug]);
        }
        $this->slugsToClean = [];
        $this->tearDownAdmin();
    }

    public function testCreateEditPublishDeleteAndProtections(): void
    {
        $slug = 'article-crud-' . bin2hex(random_bytes(4));
        $this->slugsToClean[] = $slug;

        $this->assertUnauthenticatedRedirects('GET', '/admin/articles');
        $this->assertUnauthenticatedRedirects('POST', '/admin/articles/nouveau');
        $this->assertCsrfRejected('/admin/articles/nouveau', ['title' => 'Sans CSRF']);

        $controller = $this->container->get(ArticleController::class);
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/articles')));
        $this->assertHtmlOk($controller->createForm($this->makeRequest('GET', '/admin/articles/nouveau')));

        // 1. Validation échoue si titre vide
        $invalid = $controller->store($this->makeRequest('POST', '/admin/articles/nouveau', [], ['title' => '', 'slug' => $slug]));
        self::assertSame(422, $invalid->statusCode());
        self::assertNull($this->db->fetchOne('SELECT id FROM article WHERE slug = :s', ['s' => $slug]));

        // 2. Création brouillon
        $created = $controller->store($this->makeRequest('POST', '/admin/articles/nouveau', [], [
            'action' => 'save',
            'title' => 'Article CRUD initial',
            'slug' => $slug,
            'topic' => 'web',
            'summary' => 'Résumé de test CRUD.',
            'body_json' => '[{"type":"richtext","data":{"html":"<p>Texte initial.</p>"}}]',
            'status' => 'draft',
        ]));
        self::assertSame(302, $created->statusCode());
        $row = $this->db->fetchOne('SELECT id, status, version FROM article WHERE slug = :s', ['s' => $slug]);
        self::assertNotNull($row);
        self::assertSame('draft', $row['status']);
        $id = (int) $row['id'];

        $this->assertHtmlOk($controller->editForm($this->makeRequest('GET', "/admin/articles/$id"), ['id' => (string) $id]));

        // 3. Modification + publication
        $updated = $controller->update($this->makeRequest('POST', "/admin/articles/$id", [], [
            'locale' => 'fr',
            'action' => 'publish',
            'version' => (string) $row['version'],
            'title' => 'Article CRUD publié',
            'slug' => $slug,
            'topic' => 'web',
            'summary' => 'Résumé modifié.',
            'body_json' => '[{"type":"richtext","data":{"html":"<p>Contenu publié.</p>"}}]',
            'status' => 'published',
        ]), ['id' => (string) $id]);
        self::assertSame(302, $updated->statusCode());
        $after = $this->db->fetchOne('SELECT status, published_at FROM article WHERE id = :id', ['id' => $id]);
        self::assertSame('published', $after['status'] ?? null);
        self::assertNotNull($after['published_at'] ?? null);

        // 4. Refus de suppression pour un éditeur
        $this->actAs($this->editor);
        try {
            $controller->update($this->makeRequest('POST', "/admin/articles/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
            self::fail('Un éditeur ne doit pas supprimer un article.');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode());
        }

        // 5. Suppression par un admin
        $this->actAs($this->admin);
        $deleted = $controller->update($this->makeRequest('POST', "/admin/articles/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
        self::assertSame(302, $deleted->statusCode());
        self::assertNull($this->db->fetchOne('SELECT id FROM article WHERE id = :id', ['id' => $id]));
        $this->assertRouteRole('admin_articles_index', AccountRole::Editor);
    }
}
