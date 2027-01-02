<?php

declare(strict_types=1);

namespace App\Tests\Functional\Team;

use App\Core\Http\HttpException;
use App\Core\Http\Response;
use App\Team\Controller\Admin\TeamMemberController;
use App\Team\Repository\TeamMemberRepository;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Suit une fiche d'équipe de sa création à sa suppression, refus compris.
 */
final class TeamJourneyTest extends AdminFunctionalTestCase
{
    private string $prefix = '';
    private int $mediaId = 0;

    protected function setUp(): void
    {
        $this->setUpAdmin();
        $this->prefix = 'essai-' . bin2hex(random_bytes(4));
        $hash = hash('sha256', $this->prefix);
        $this->db->execute(
            'INSERT INTO media (path, mime, width, height, size, sha256, created_at, updated_at)
             VALUES (:path, :mime, 800, 800, 10, :sha, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            ['path' => "essai/$hash.png", 'mime' => 'image/png', 'sha' => $hash],
        );
        $this->mediaId = (int) $this->db->fetchOne('SELECT id FROM media WHERE sha256 = :s', ['s' => $hash])['id'];
    }

    protected function tearDown(): void
    {
        $this->db->execute('DELETE FROM team_member WHERE slug LIKE :s', ['s' => $this->prefix . '%']);
        $this->db->execute('DELETE FROM redirect WHERE from_path LIKE :s', ['s' => '/equipe/' . $this->prefix . '%']);
        $this->db->execute('DELETE FROM media WHERE id = :id', ['id' => $this->mediaId]);
        $this->tearDownAdmin();
    }

    /**
     * @param array<string, string> $post
     */
    private function store(array $post): int
    {
        return $this->container->get(TeamMemberController::class)
            ->store($this->makeRequest('POST', '/admin/equipe/nouveau', [], $post))
            ->statusCode();
    }

    /** @return array{id: int, version: int} */
    private function row(string $slug): array
    {
        $row = $this->db->fetchOne('SELECT id, version FROM team_member WHERE slug = :s', ['s' => $slug]);
        self::assertNotNull($row);

        return ['id' => (int) $row['id'], 'version' => (int) $row['version']];
    }

    /**
     * @param array<string, string> $post
     */
    private function update(string $slug, array $post, ?int $version = null): Response
    {
        $row = $this->row($slug);

        return $this->container->get(TeamMemberController::class)->update(
            $this->makeRequest('POST', '/admin/equipe/' . $row['id'], [], $post + ['version' => (string) ($version ?? $row['version'])]),
            ['id' => (string) $row['id']],
        );
    }

    public function testRefusedInput(): void
    {
        $slug = $this->prefix . '-a';
        self::assertSame(422, $this->store([
            'full_name' => str_repeat('a', 300),
            'slug' => '!!!',
            'role_title' => str_repeat('a', 300),
            'bio' => str_repeat('a', 5000),
            'cover_alt' => str_repeat('a', 300),
            'sort_order' => '-1',
            'cover_media_id' => '999999999',
        ]));
        self::assertSame(422, $this->store(['full_name' => 'Essai', 'slug' => $slug, 'cover_media_id' => (string) $this->mediaId]));
        self::assertSame(302, $this->store(['full_name' => 'Essai', 'slug' => $slug]));
        self::assertSame(422, $this->store(['full_name' => 'Essai', 'slug' => $slug]));
        self::assertSame(422, $this->store(['full_name' => 'Essai', 'slug' => $this->prefix . '-b', 'role_title' => '[prix:inconnu]']));

        self::assertSame(422, $this->update($slug, ['full_name' => '', 'slug' => $slug])->statusCode());
        self::assertSame(422, $this->update($slug, ['full_name' => 'x', 'slug' => $slug, 'bio' => '[prix:inconnu]'])->statusCode());
        self::assertSame(409, $this->update($slug, ['full_name' => 'x', 'slug' => $slug], 99)->statusCode());
        self::assertSame(409, $this->update($slug, ['locale' => 'en', 'role_title' => 'x'], 99)->statusCode());

        try {
            $this->container->get(TeamMemberController::class)
                ->editForm($this->makeRequest('GET', '/admin/equipe/999999999'), ['id' => '999999999']);
            self::fail('Une fiche inconnue ne doit pas s’ouvrir.');
        } catch (HttpException $exception) {
            self::assertSame(404, $exception->statusCode());
        }
    }

    public function testPublicationJourney(): void
    {
        // Sans adresse saisie, elle est tirée du nom et coupée à la longueur permise.
        self::assertSame(302, $this->store(['full_name' => $this->prefix . ' ' . str_repeat('œœœ ', 35)]));
        self::assertSame(302, $this->store(['full_name' => str_replace('-', '', $this->prefix) . str_repeat('œ', 100)]));
        $this->db->execute('DELETE FROM team_member WHERE slug LIKE :s', ['s' => str_replace('-', '', $this->prefix) . '%']);

        $slug = $this->prefix . '-fiche';
        $photo = ['cover_media_id' => (string) $this->mediaId, 'cover_alt' => 'Portrait'];
        self::assertSame(302, $this->store(['full_name' => 'Camille Essai', 'slug' => "equipe/$slug", 'action' => 'publish', 'role_title' => 'Rôle'] + $photo));
        $base = ['full_name' => 'Camille Essai', 'slug' => $slug] + $photo;
        $location = fn (array $post): string => (string) $this->update($slug, $post + $base)->headers()['Location'];

        self::assertStringEndsWith('saved', $location(['action' => 'publish']));
        self::assertStringEndsWith('hidden', $location(['action' => 'hide']));
        self::assertStringEndsWith('published', $location(['action' => 'publish']));
        self::assertStringEndsWith('saved', $location(['locale' => 'en', 'role_title' => 'Role']));

        $repository = $this->container->get(TeamMemberRepository::class);
        $id = $this->row($slug)['id'];
        self::assertSame('Camille Essai', $repository->findVisibleNameById($id));
        self::assertNull($repository->findVisibleNameById(999999999));
        self::assertTrue($repository->exists($id));
        self::assertGreaterThanOrEqual(1, $repository->countVisible());
        self::assertContains($id, array_column($repository->listChoices(), 'id'));
        foreach (['visible', 'hidden'] as $status) {
            $repository->countFiltered($status, '');
        }

        $controller = $this->container->get(TeamMemberController::class);
        foreach (['published', 'hidden', 'saved', 'x'] as $toast) {
            $this->assertHtmlOk($controller->editForm($this->makeRequest('GET', "/admin/equipe/$id", ['saved' => $toast, 'lang' => 'en']), ['id' => (string) $id]));
        }
        foreach ([['status' => 'published', 'q' => $slug], ['status' => 'draft', 'q' => '100%_'], ['status' => 'zz', 'saved' => 'deleted']] as $query) {
            $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/equipe', $query)));
        }

        // Une fiche déjà publiée qui change d'adresse laisse une redirection.
        $this->update($slug, ['action' => 'save', 'slug' => $slug . '-bis'] + $base);
        self::assertNotNull($this->db->fetchOne('SELECT 1 AS ok FROM redirect WHERE from_path = :p', ['p' => "/equipe/$slug"]));
        self::assertSame(302, $this->update($slug . '-bis', ['action' => 'delete'])->statusCode());
    }
}
