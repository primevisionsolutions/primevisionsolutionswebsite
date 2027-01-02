<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Core\Http\HttpException;
use App\Core\Security\AccountRole;
use App\Team\Controller\Admin\TeamMemberController;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Vérifie le CRUD dashboard des membres de l'équipe (création, visibilité, suppression, droits et CSRF).
 */
final class AdminTeamMemberTest extends AdminFunctionalTestCase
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
            $this->db->execute('DELETE FROM team_member WHERE slug = :s', ['s' => $slug]);
        }
        $this->slugsToClean = [];
        $this->tearDownAdmin();
    }

    public function testCreatePublishHideDeleteAndProtections(): void
    {
        $slug = 'membre-crud-' . bin2hex(random_bytes(4));
        $this->slugsToClean[] = $slug;

        $this->assertUnauthenticatedRedirects('GET', '/admin/equipe');
        $this->assertUnauthenticatedRedirects('POST', '/admin/equipe/nouveau');
        $this->assertCsrfRejected('/admin/equipe/nouveau', ['full_name' => 'Sans CSRF']);

        $controller = $this->container->get(TeamMemberController::class);
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/equipe')));
        $this->assertHtmlOk($controller->createForm($this->makeRequest('GET', '/admin/equipe/nouveau')));

        // 1. Validation échoue si nom vide
        $invalid = $controller->store($this->makeRequest('POST', '/admin/equipe/nouveau', [], ['full_name' => '', 'slug' => $slug]));
        self::assertSame(422, $invalid->statusCode());
        self::assertNull($this->db->fetchOne('SELECT id FROM team_member WHERE slug = :s', ['s' => $slug]));

        // 2. Création masquée
        $created = $controller->store($this->makeRequest('POST', '/admin/equipe/nouveau', [], [
            'action' => 'save',
            'full_name' => 'Claire CRUD',
            'slug' => $slug,
            'role_title' => 'Cheffe de projet',
            'bio' => 'Biographie de test CRUD.',
            'sort_order' => '5',
        ]));
        self::assertSame(302, $created->statusCode());
        $row = $this->db->fetchOne('SELECT id, is_visible, version FROM team_member WHERE slug = :s', ['s' => $slug]);
        self::assertNotNull($row);
        self::assertSame(0, (int) $row['is_visible']);
        $id = (int) $row['id'];

        $this->assertHtmlOk($controller->editForm($this->makeRequest('GET', "/admin/equipe/$id"), ['id' => (string) $id]));

        // 3. Publication puis masquage
        $published = $controller->update($this->makeRequest('POST', "/admin/equipe/$id", [], [
            'locale' => 'fr',
            'action' => 'publish',
            'version' => (string) $row['version'],
            'full_name' => 'Claire CRUD Publiée',
            'slug' => $slug,
            'role_title' => 'Directrice projet',
            'bio' => 'Bio mise à jour.',
            'sort_order' => '5',
        ]), ['id' => (string) $id]);
        self::assertSame(302, $published->statusCode());
        $after = $this->db->fetchOne('SELECT is_visible FROM team_member WHERE id = :id', ['id' => $id]);
        self::assertSame(1, (int) ($after['is_visible'] ?? 0));

        // 4. Éditeur interdit en suppression
        $this->actAs($this->editor);
        try {
            $controller->update($this->makeRequest('POST', "/admin/equipe/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
            self::fail('Un éditeur ne doit pas supprimer un membre.');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode());
        }

        // 5. Suppression admin
        $this->actAs($this->admin);
        $deleted = $controller->update($this->makeRequest('POST', "/admin/equipe/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
        self::assertSame(302, $deleted->statusCode());
        self::assertNull($this->db->fetchOne('SELECT id FROM team_member WHERE id = :id', ['id' => $id]));
        $this->assertRouteRole('admin_team_index', AccountRole::Editor);
    }
}
