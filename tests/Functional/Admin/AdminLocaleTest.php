<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Core\Security\AccountRole;
use App\Localization\Controller\Admin\LocaleController;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Vérifie le CRUD dashboard des langues (liste, création, édition, bascule actif/masqué, droits et CSRF).
 */
final class AdminLocaleTest extends AdminFunctionalTestCase
{
    /** @var list<string> */
    private array $codesToClean = [];

    protected function setUp(): void
    {
        $this->setUpAdmin();
    }

    protected function tearDown(): void
    {
        foreach ($this->codesToClean as $code) {
            $this->db->execute('DELETE FROM locale WHERE code = :c', ['c' => $code]);
        }
        $this->codesToClean = [];
        $this->tearDownAdmin();
    }

    public function testCreateEditToggleAndProtections(): void
    {
        $code = 'es';
        $this->db->execute('DELETE FROM locale WHERE code = :c', ['c' => $code]);
        $this->codesToClean[] = $code;

        $this->assertUnauthenticatedRedirects('GET', '/admin/langues');
        $this->assertUnauthenticatedRedirects('POST', '/admin/langues/nouveau');
        $this->assertCsrfRejected('/admin/langues/nouveau', ['code' => 'es']);
        $this->assertRouteRole('admin_locales_index', AccountRole::Admin);
        $this->assertRouteRole('admin_locales_create', AccountRole::Admin);
        $this->assertRouteRole('admin_locales_update', AccountRole::Admin);

        $controller = $this->container->get(LocaleController::class);
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/langues')));
        $this->assertHtmlOk($controller->createForm($this->makeRequest('GET', '/admin/langues/nouveau')));

        // 1. Validation échoue si code invalide
        $invalid = $controller->create($this->makeRequest('POST', '/admin/langues/nouveau', [], ['code' => 'INVALID', 'label' => 'Espagnol']));
        self::assertSame(422, $invalid->statusCode());
        self::assertNull($this->db->fetchOne('SELECT code FROM locale WHERE code = :c', ['c' => $code]));

        // 2. Création
        $created = $controller->create($this->makeRequest('POST', '/admin/langues/nouveau', [], [
            'code' => $code,
            'label' => 'Espagnol',
            'position' => '10',
            'is_active' => '0',
            'is_indexable' => '0',
        ]));
        self::assertSame(302, $created->statusCode());
        $row = $this->db->fetchOne('SELECT label, is_active FROM locale WHERE code = :c', ['c' => $code]);
        self::assertNotNull($row);
        self::assertSame('Espagnol', $row['label']);
        self::assertSame(0, (int) $row['is_active']);

        $this->assertHtmlOk($controller->edit($this->makeRequest('GET', "/admin/langues/$code"), ['code' => $code]));
        self::assertSame(404, $controller->edit($this->makeRequest('GET', '/admin/langues/zz'), ['code' => 'zz'])->statusCode());

        // 3. Activation + mise à jour
        $shown = $controller->update($this->makeRequest('POST', "/admin/langues/$code", [], ['action' => 'show']), ['code' => $code]);
        self::assertSame(302, $shown->statusCode());
        self::assertSame(1, (int) ($this->db->fetchOne('SELECT is_active FROM locale WHERE code = :c', ['c' => $code])['is_active'] ?? 0));

        $updated = $controller->update($this->makeRequest('POST', "/admin/langues/$code", [], [
            'label' => 'Español',
            'position' => '12',
            'is_active' => '1',
            'is_indexable' => '1',
        ]), ['code' => $code]);
        self::assertSame(302, $updated->statusCode());
        $after = $this->db->fetchOne('SELECT label, position, is_indexable FROM locale WHERE code = :c', ['c' => $code]);
        self::assertSame('Español', $after['label'] ?? null);
        self::assertSame(12, (int) ($after['position'] ?? 0));
        self::assertSame(1, (int) ($after['is_indexable'] ?? 0));
    }
}
