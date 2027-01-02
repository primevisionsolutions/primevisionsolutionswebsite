<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\ClientLogo\Controller\Admin\ClientLogoController;
use App\Core\Http\HttpException;
use App\Core\Security\AccountRole;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Vérifie le CRUD dashboard des logos clients (création, visibilité, suppression, droits et CSRF).
 */
final class AdminClientLogoTest extends AdminFunctionalTestCase
{
    /** @var list<int> */
    private array $idsToClean = [];

    protected function setUp(): void
    {
        $this->setUpAdmin();
    }

    protected function tearDown(): void
    {
        foreach ($this->idsToClean as $id) {
            $this->db->execute('DELETE FROM client_logo WHERE id = :id', ['id' => $id]);
        }
        $this->idsToClean = [];
        $this->tearDownAdmin();
    }

    public function testCreatePublishHideDeleteAndProtections(): void
    {
        $name = 'Client CRUD ' . bin2hex(random_bytes(4));

        $this->assertUnauthenticatedRedirects('GET', '/admin/logos');
        $this->assertUnauthenticatedRedirects('POST', '/admin/logos/nouveau');
        $this->assertCsrfRejected('/admin/logos/nouveau', ['name' => 'Sans CSRF']);

        $controller = $this->container->get(ClientLogoController::class);
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/logos')));
        $this->assertHtmlOk($controller->createForm($this->makeRequest('GET', '/admin/logos/nouveau')));

        // 1. Validation échoue si nom vide
        $invalid = $controller->store($this->makeRequest('POST', '/admin/logos/nouveau', [], ['name' => '']));
        self::assertSame(422, $invalid->statusCode());

        // 2. Création masquée
        $created = $controller->store($this->makeRequest('POST', '/admin/logos/nouveau', [], [
            'action' => 'save',
            'name' => $name,
            'website_url' => 'https://example.com',
            'sort_order' => '2',
        ]));
        self::assertSame(302, $created->statusCode());
        $row = $this->db->fetchOne('SELECT id, is_visible, version FROM client_logo WHERE name = :n', ['n' => $name]);
        self::assertNotNull($row);
        self::assertSame(0, (int) $row['is_visible']);
        $id = (int) $row['id'];
        $this->idsToClean[] = $id;

        $this->assertHtmlOk($controller->editForm($this->makeRequest('GET', "/admin/logos/$id"), ['id' => (string) $id]));

        // 3. Publication refusée sans image, puis acceptée avec un média existant
        $noLogo = $controller->update($this->makeRequest('POST', "/admin/logos/$id", [], [
            'action' => 'publish',
            'version' => (string) $row['version'],
            'name' => $name . ' Modifié',
            'website_url' => 'https://example.com',
            'sort_order' => '3',
        ]), ['id' => (string) $id]);
        self::assertSame(422, $noLogo->statusCode());

        $mediaRow = $this->db->fetchOne('SELECT id FROM media LIMIT 1');
        self::assertNotNull($mediaRow);
        $published = $controller->update($this->makeRequest('POST', "/admin/logos/$id", [], [
            'action' => 'publish',
            'version' => (string) $row['version'],
            'name' => $name . ' Modifié',
            'website_url' => 'https://example.com',
            'sort_order' => '3',
            'cover_media_id' => (string) $mediaRow['id'],
        ]), ['id' => (string) $id]);
        self::assertSame(302, $published->statusCode());
        $after = $this->db->fetchOne('SELECT is_visible, sort_order FROM client_logo WHERE id = :id', ['id' => $id]);
        self::assertSame(1, (int) ($after['is_visible'] ?? 0));
        self::assertSame(3, (int) ($after['sort_order'] ?? 0));

        // 4. Éditeur interdit en suppression
        $this->actAs($this->editor);
        try {
            $controller->update($this->makeRequest('POST', "/admin/logos/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
            self::fail('Un éditeur ne doit pas supprimer un logo.');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode());
        }

        // 5. Suppression admin
        $this->actAs($this->admin);
        $deleted = $controller->update($this->makeRequest('POST', "/admin/logos/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
        self::assertSame(302, $deleted->statusCode());
        self::assertNull($this->db->fetchOne('SELECT id FROM client_logo WHERE id = :id', ['id' => $id]));
        $this->assertRouteRole('admin_client_logos_index', AccountRole::Editor);
    }
}
