<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Core\Http\HttpException;
use App\Core\Security\AccountRole;
use App\Portfolio\Controller\Admin\ProjectController;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Vérifie le CRUD dashboard des réalisations (création, édition, publication, suppression, droits et CSRF).
 */
final class AdminProjectTest extends AdminFunctionalTestCase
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
            $this->db->execute('DELETE FROM project WHERE slug = :s', ['s' => $slug]);
        }
        $this->slugsToClean = [];
        $this->tearDownAdmin();
    }

    public function testCreateEditPublishDeleteAndProtections(): void
    {
        $slug = 'projet-crud-' . bin2hex(random_bytes(4));
        $this->slugsToClean[] = $slug;

        $this->assertUnauthenticatedRedirects('GET', '/admin/realisations');
        $this->assertUnauthenticatedRedirects('POST', '/admin/realisations/nouveau');
        $this->assertCsrfRejected('/admin/realisations/nouveau', ['name' => 'Sans CSRF']);

        $controller = $this->container->get(ProjectController::class);
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/realisations')));
        $this->assertHtmlOk($controller->createForm($this->makeRequest('GET', '/admin/realisations/nouveau')));

        // 1. Validation échoue si nom/titre vides
        $invalid = $controller->store($this->makeRequest('POST', '/admin/realisations/nouveau', [], ['name' => '', 'slug' => $slug]));
        self::assertSame(422, $invalid->statusCode());
        self::assertNull($this->db->fetchOne('SELECT id FROM project WHERE slug = :s', ['s' => $slug]));

        // 2. Création brouillon
        $created = $controller->store($this->makeRequest('POST', '/admin/realisations/nouveau', [], [
            'action' => 'save',
            'name' => 'Projet CRUD',
            'title' => 'Titre projet CRUD',
            'slug' => $slug,
            'kind' => 'client',
            'service_code' => 'web',
            'year' => '2026',
            'position' => '10',
            'summary' => 'Résumé projet CRUD.',
            'status' => 'draft',
        ]));
        self::assertSame(302, $created->statusCode());
        $row = $this->db->fetchOne('SELECT id, status, version FROM project WHERE slug = :s', ['s' => $slug]);
        self::assertNotNull($row);
        self::assertSame('draft', $row['status']);
        $id = (int) $row['id'];

        $this->assertHtmlOk($controller->editForm($this->makeRequest('GET', "/admin/realisations/$id"), ['id' => (string) $id]));

        // 3. Modification + publication
        $updated = $controller->update($this->makeRequest('POST', "/admin/realisations/$id", [], [
            'locale' => 'fr',
            'action' => 'publish',
            'version' => (string) $row['version'],
            'name' => 'Projet CRUD publié',
            'title' => 'Titre projet publié',
            'slug' => $slug,
            'kind' => 'client',
            'service_code' => 'web',
            'year' => '2026',
            'position' => '10',
            'summary' => 'Résumé mis à jour.',
            'status' => 'published',
        ]), ['id' => (string) $id]);
        self::assertSame(302, $updated->statusCode());
        $after = $this->db->fetchOne('SELECT status, published_at FROM project WHERE id = :id', ['id' => $id]);
        self::assertSame('published', $after['status'] ?? null);
        self::assertNotNull($after['published_at'] ?? null);

        // 4. Éditeur interdit en suppression
        $this->actAs($this->editor);
        try {
            $controller->update($this->makeRequest('POST', "/admin/realisations/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
            self::fail('Un éditeur ne doit pas supprimer une réalisation.');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode());
        }

        // 5. Suppression admin
        $this->actAs($this->admin);
        $deleted = $controller->update($this->makeRequest('POST', "/admin/realisations/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
        self::assertSame(302, $deleted->statusCode());
        self::assertNull($this->db->fetchOne('SELECT id FROM project WHERE id = :id', ['id' => $id]));
        $this->assertRouteRole('admin_projects_index', AccountRole::Editor);
    }
}
