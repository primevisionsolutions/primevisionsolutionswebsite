<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Career\Controller\Admin\JobOfferController;
use App\Core\Http\HttpException;
use App\Core\Security\AccountRole;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Vérifie le CRUD dashboard des offres d'emploi (création, édition, publication, suppression, droits et CSRF).
 */
final class AdminJobOfferTest extends AdminFunctionalTestCase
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
            $this->db->execute('DELETE FROM job_offer WHERE slug = :s', ['s' => $slug]);
        }
        $this->slugsToClean = [];
        $this->tearDownAdmin();
    }

    public function testCreateEditPublishDeleteAndProtections(): void
    {
        $slug = 'offre-crud-' . bin2hex(random_bytes(4));
        $this->slugsToClean[] = $slug;

        $this->assertUnauthenticatedRedirects('GET', '/admin/offres');
        $this->assertUnauthenticatedRedirects('POST', '/admin/offres/nouveau');
        $this->assertCsrfRejected('/admin/offres/nouveau', ['title' => 'Sans CSRF']);

        $controller = $this->container->get(JobOfferController::class);
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/offres')));
        $this->assertHtmlOk($controller->createForm($this->makeRequest('GET', '/admin/offres/nouveau')));

        // 1. Validation échoue si titre vide
        $invalid = $controller->store($this->makeRequest('POST', '/admin/offres/nouveau', [], ['title' => '', 'slug' => $slug]));
        self::assertSame(422, $invalid->statusCode());
        self::assertNull($this->db->fetchOne('SELECT id FROM job_offer WHERE slug = :s', ['s' => $slug]));

        // 2. Création brouillon
        $created = $controller->store($this->makeRequest('POST', '/admin/offres/nouveau', [], [
            'action' => 'save',
            'title' => 'Offre CRUD initiale',
            'slug' => $slug,
            'department' => 'Développement',
            'contract_type' => 'CDI',
            'location' => 'Paris 8e',
            'summary' => 'Résumé offre CRUD.',
            'description_html' => '<p>Description initiale.</p>',
            'status' => 'draft',
        ]));
        self::assertSame(302, $created->statusCode());
        $row = $this->db->fetchOne('SELECT id, status, version FROM job_offer WHERE slug = :s', ['s' => $slug]);
        self::assertNotNull($row);
        self::assertSame('draft', $row['status']);
        $id = (int) $row['id'];

        $this->assertHtmlOk($controller->editForm($this->makeRequest('GET', "/admin/offres/$id"), ['id' => (string) $id]));

        // 3. Modification + publication
        $updated = $controller->update($this->makeRequest('POST', "/admin/offres/$id", [], [
            'locale' => 'fr',
            'action' => 'publish',
            'version' => (string) $row['version'],
            'title' => 'Offre CRUD publiée',
            'slug' => $slug,
            'department' => 'Développement',
            'contract_type' => 'CDI',
            'location' => 'Paris 8e',
            'summary' => 'Résumé mis à jour.',
            'description_html' => '<p>Description publiée.</p>',
            'status' => 'published',
        ]), ['id' => (string) $id]);
        self::assertSame(302, $updated->statusCode());
        $after = $this->db->fetchOne('SELECT status, published_at FROM job_offer WHERE id = :id', ['id' => $id]);
        self::assertSame('published', $after['status'] ?? null);
        self::assertNotNull($after['published_at'] ?? null);

        // 4. Éditeur interdit en suppression
        $this->actAs($this->editor);
        try {
            $controller->update($this->makeRequest('POST', "/admin/offres/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
            self::fail('Un éditeur ne doit pas supprimer une offre.');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode());
        }

        // 5. Suppression admin
        $this->actAs($this->admin);
        $deleted = $controller->update($this->makeRequest('POST', "/admin/offres/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
        self::assertSame(302, $deleted->statusCode());
        self::assertNull($this->db->fetchOne('SELECT id FROM job_offer WHERE id = :id', ['id' => $id]));
        $this->assertRouteRole('admin_jobs_index', AccountRole::Editor);
    }
}
