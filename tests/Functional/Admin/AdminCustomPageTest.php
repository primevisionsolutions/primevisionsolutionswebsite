<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Core\Http\HttpException;
use App\Core\Security\AccountRole;
use App\Page\Controller\Admin\CustomPageController;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Vérifie le CRUD dashboard des pages personnalisées (création, édition, publication, suppression, droits et CSRF).
 */
final class AdminCustomPageTest extends AdminFunctionalTestCase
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
            $this->db->execute('DELETE FROM custom_page WHERE slug = :s', ['s' => $slug]);
        }
        $this->slugsToClean = [];
        $this->tearDownAdmin();
    }

    public function testCreateEditPublishDeleteAndProtections(): void
    {
        $slug = 'page-crud-' . bin2hex(random_bytes(4));
        $this->slugsToClean[] = $slug;

        $this->assertUnauthenticatedRedirects('GET', '/admin/pages');
        $this->assertUnauthenticatedRedirects('POST', '/admin/pages/nouveau');
        $this->assertCsrfRejected('/admin/pages/nouveau', ['title' => 'Sans CSRF']);

        $controller = $this->container->get(CustomPageController::class);
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/pages')));
        $this->assertHtmlOk($controller->createForm($this->makeRequest('GET', '/admin/pages/nouveau')));

        // 1. Validation échoue si titre vide
        $invalid = $controller->store($this->makeRequest('POST', '/admin/pages/nouveau', [], ['title' => '', 'slug' => $slug]));
        self::assertSame(422, $invalid->statusCode());
        self::assertNull($this->db->fetchOne('SELECT id FROM custom_page WHERE slug = :s', ['s' => $slug]));

        // 2. Création brouillon
        $created = $controller->store($this->makeRequest('POST', '/admin/pages/nouveau', [], [
            'action' => 'save',
            'title' => 'Page CRUD initiale',
            'slug' => $slug,
            'summary' => 'Résumé page CRUD.',
            'body_html' => '<p>Contenu initial.</p>',
            'is_indexable' => '1',
        ]));
        self::assertSame(302, $created->statusCode());
        $row = $this->db->fetchOne('SELECT id, status, version FROM custom_page WHERE slug = :s', ['s' => $slug]);
        self::assertNotNull($row);
        self::assertSame('draft', $row['status']);
        $id = (int) $row['id'];

        $this->assertHtmlOk($controller->editForm($this->makeRequest('GET', "/admin/pages/$id"), ['id' => (string) $id]));

        // 3. Modification + publication
        $updated = $controller->update($this->makeRequest('POST', "/admin/pages/$id", [], [
            'locale' => 'fr',
            'action' => 'publish',
            'version' => (string) $row['version'],
            'title' => 'Page CRUD publiée',
            'slug' => $slug,
            'summary' => 'Résumé mis à jour.',
            'body_html' => '<p>Contenu publié.</p>',
            'is_indexable' => '1',
        ]), ['id' => (string) $id]);
        self::assertSame(302, $updated->statusCode());
        $after = $this->db->fetchOne('SELECT status, published_at FROM custom_page WHERE id = :id', ['id' => $id]);
        self::assertSame('published', $after['status'] ?? null);
        self::assertNotNull($after['published_at'] ?? null);

        // 4. Éditeur interdit en suppression
        $this->actAs($this->editor);
        try {
            $controller->update($this->makeRequest('POST', "/admin/pages/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
            self::fail('Un éditeur ne doit pas supprimer une page.');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode());
        }

        // 5. Suppression admin
        $this->actAs($this->admin);
        $deleted = $controller->update($this->makeRequest('POST', "/admin/pages/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
        self::assertSame(302, $deleted->statusCode());
        self::assertNull($this->db->fetchOne('SELECT id FROM custom_page WHERE id = :id', ['id' => $id]));
        $this->assertRouteRole('admin_pages_index', AccountRole::Editor);
    }
}
