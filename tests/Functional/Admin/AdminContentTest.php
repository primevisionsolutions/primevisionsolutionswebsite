<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Content\Controller\Admin\ContentController;
use App\Content\Service\ContentWriter;
use App\Core\Security\AccountRole;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Vérifie le dashboard des textes (liste, édition, validation, sauvegarde, réinitialisation, droits et CSRF).
 */
final class AdminContentTest extends AdminFunctionalTestCase
{
    private string $keyToReset = 'contact.ouverture.titre';

    protected function setUp(): void
    {
        $this->setUpAdmin();
    }

    protected function tearDown(): void
    {
        $this->container->get(ContentWriter::class)->resetField($this->keyToReset, 'fr');
        $this->tearDownAdmin();
    }

    public function testEditValidateSaveResetAndProtections(): void
    {
        $this->assertUnauthenticatedRedirects('GET', '/admin/textes');
        $this->assertUnauthenticatedRedirects('POST', '/admin/textes/contact');
        $this->assertCsrfRejected('/admin/textes/contact', ['locale' => 'fr', 'section' => 'ouverture']);
        $this->assertRouteRole('admin_content_index', AccountRole::Editor);
        $this->assertRouteRole('admin_content_update', AccountRole::Editor);

        $controller = $this->container->get(ContentController::class);
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/textes')));
        $this->assertHtmlOk($controller->edit($this->makeRequest('GET', '/admin/textes/contact'), ['page' => 'contact']));

        // 1. Validation échoue si champ dépasse la longueur max (90)
        $invalid = $controller->update($this->makeRequest('POST', '/admin/textes/contact', [], [
            'locale' => 'fr',
            'section' => 'ouverture',
            'fields' => ['titre' => str_repeat('a', 95)],
        ]), ['page' => 'contact']);
        self::assertSame(422, $invalid->statusCode());

        // 2. Sauvegarde valide vérifiée en base
        $sentinel = 'Titre Test CRUD';
        $saved = $controller->update($this->makeRequest('POST', '/admin/textes/contact', [], [
            'locale' => 'fr',
            'section' => 'ouverture',
            'fields' => ['titre' => $sentinel],
        ]), ['page' => 'contact']);
        self::assertSame(302, $saved->statusCode());
        $row = $this->db->fetchOne('SELECT value FROM content_value WHERE content_key = :k AND locale = :l', ['k' => $this->keyToReset, 'l' => 'fr']);
        self::assertNotNull($row);
        self::assertStringContainsString($sentinel, (string) $row['value']);

        // 3. Réinitialisation supprime la surcharge en base
        $reset = $controller->update($this->makeRequest('POST', '/admin/textes/contact', [], [
            'locale' => 'fr',
            'section' => 'ouverture',
            'reset_field' => 'titre',
        ]), ['page' => 'contact']);
        self::assertSame(302, $reset->statusCode());
        self::assertNull($this->db->fetchOne('SELECT value FROM content_value WHERE content_key = :k AND locale = :l', ['k' => $this->keyToReset, 'l' => 'fr']));
    }
}
