<?php

declare(strict_types=1);

namespace App\Tests\Functional\ClientLogo;

use App\ClientLogo\Controller\Admin\ClientLogoController;
use App\ClientLogo\Repository\ClientLogoRepository;
use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Éprouve la liste, les saisies refusées, le conflit de version et le masquage d'un logo client.
 */
final class ClientLogoEdgesTest extends AdminFunctionalTestCase
{
    private string $name = '';

    protected function setUp(): void
    {
        $this->setUpAdmin();
        $this->name = 'Essai ' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        $this->db->execute('DELETE FROM client_logo WHERE name LIKE :n', ['n' => $this->name . '%']);
        $this->tearDownAdmin();
    }

    /** @param array<string, mixed> $post */
    private function submit(array $post): Request
    {
        return $this->makeRequest('POST', '/admin/logos', [], $post + ['name' => $this->name]);
    }

    public function testListValidationAndConflicts(): void
    {
        $controller = $this->container->get(ClientLogoController::class);
        $media = $this->db->fetchOne('SELECT id FROM media LIMIT 1');
        self::assertNotNull($media);
        $logo = (string) $media['id'];

        self::assertSame(302, $controller->store($this->submit(['action' => 'publish', 'cover_media_id' => $logo, 'website_url' => 'https://example.com']))->statusCode());
        $row = $this->db->fetchOne('SELECT id, version FROM client_logo WHERE name = :n', ['n' => $this->name]);
        self::assertNotNull($row);
        $params = ['id' => (string) $row['id']];

        foreach (['visible', 'hidden', 'autre'] as $status) {
            $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/logos', ['status' => $status, 'q' => 'Essai %_'])));
        }
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/logos', ['saved' => 'deleted'])));
        foreach (['published', 'hidden', 'saved'] as $toast) {
            $this->assertHtmlOk($controller->editForm($this->makeRequest('GET', '/admin/logos/1', ['saved' => $toast]), $params));
        }
        self::assertNotEmpty($this->container->get(ClientLogoRepository::class)->listVisible());

        $invalid = [
            ['name' => str_repeat('a', 300)],
            ['website_url' => 'pas une adresse'],
            ['website_url' => 'ftp://example.com'],
            ['sort_order' => 'x'],
            ['cover_media_id' => '999999999'],
        ];
        foreach ($invalid as $post) {
            self::assertSame(422, $controller->store($this->submit($post))->statusCode());
        }

        $fields = ['version' => (string) $row['version'], 'cover_media_id' => $logo];
        self::assertSame(422, $controller->update($this->submit(['name' => ''] + $fields), $params)->statusCode());
        self::assertSame(302, $controller->update($this->submit(['action' => 'hide'] + $fields), $params)->statusCode());
        self::assertSame(409, $controller->update($this->submit(['action' => 'save'] + $fields), $params)->statusCode());
        $fields['version'] = (string) ((int) $row['version'] + 1);
        self::assertSame(302, $controller->update($this->submit(['action' => 'save'] + $fields), $params)->statusCode());

        $this->expectException(HttpException::class);
        $controller->editForm($this->makeRequest('GET', '/admin/logos/999999999'), ['id' => '999999999']);
    }
}
