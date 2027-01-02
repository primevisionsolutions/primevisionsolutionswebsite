<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Core\Http\HttpException;
use App\Core\Security\AccountRole;
use App\Newsletter\Controller\Admin\SubscriberController;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Vérifie le dashboard des abonnés newsletter (liste, export CSV, statut, droits de suppression et CSRF).
 */
final class AdminNewsletterTest extends AdminFunctionalTestCase
{
    /** @var list<string> */
    private array $emailsToClean = [];

    protected function setUp(): void
    {
        $this->setUpAdmin();
    }

    protected function tearDown(): void
    {
        foreach ($this->emailsToClean as $email) {
            $this->db->execute('DELETE FROM newsletter_subscriber WHERE email = :e', ['e' => $email]);
        }
        $this->emailsToClean = [];
        $this->tearDownAdmin();
    }

    public function testListExportStatusDeleteAndProtections(): void
    {
        $email = 'nl_adm_' . bin2hex(random_bytes(4)) . '@example.invalid';
        $this->emailsToClean[] = $email;
        $this->db->execute(
            "INSERT INTO newsletter_subscriber (email, status, source, token_hash, consent_at, confirmed_at, created_at, updated_at)
             VALUES (:e, 'confirmed', 'footer', :h, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP())",
            ['e' => $email, 'h' => hash('sha256', random_bytes(16))],
        );
        $id = $this->db->lastInsertId();

        $this->assertUnauthenticatedRedirects('GET', '/admin/newsletter');
        $this->assertUnauthenticatedRedirects('POST', "/admin/newsletter/$id");
        $this->assertCsrfRejected("/admin/newsletter/$id", ['action' => 'unsubscribe']);
        $this->assertRouteRole('admin_newsletter_index', AccountRole::Editor);

        $controller = $this->container->get(SubscriberController::class);
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/newsletter', ['q' => $email])));
        $this->assertHtmlOk($controller->showEdit($this->makeRequest('GET', "/admin/newsletter/$id"), ['id' => (string) $id]));

        // Export CSV contient l'abonné confirmé
        $csv = $controller->export($this->makeRequest('GET', '/admin/newsletter/export'));
        self::assertSame(200, $csv->statusCode());
        self::assertStringContainsString($email, $csv->content());

        // Action invalide -> 400
        self::assertSame(400, $controller->update($this->makeRequest('POST', "/admin/newsletter/$id", [], ['action' => 'inconnue']), ['id' => (string) $id])->statusCode());

        // Désinscription -> réinscription vérifiées en base
        $unsub = $controller->update($this->makeRequest('POST', "/admin/newsletter/$id", [], ['action' => 'unsubscribe']), ['id' => (string) $id]);
        self::assertSame(302, $unsub->statusCode());
        self::assertSame('unsubscribed', $this->db->fetchOne('SELECT status FROM newsletter_subscriber WHERE id = :id', ['id' => $id])['status'] ?? null);

        $resub = $controller->update($this->makeRequest('POST', "/admin/newsletter/$id", [], ['action' => 'resubscribe']), ['id' => (string) $id]);
        self::assertSame(302, $resub->statusCode());
        self::assertSame('pending', $this->db->fetchOne('SELECT status FROM newsletter_subscriber WHERE id = :id', ['id' => $id])['status'] ?? null);

        // Éditeur interdit en suppression
        $this->actAs($this->editor);
        try {
            $controller->update($this->makeRequest('POST', "/admin/newsletter/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
            self::fail('Un éditeur ne doit pas supprimer un abonné.');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode());
        }

        // Suppression admin
        $this->actAs($this->admin);
        $deleted = $controller->update($this->makeRequest('POST', "/admin/newsletter/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
        self::assertSame(302, $deleted->statusCode());
        self::assertNull($this->db->fetchOne('SELECT id FROM newsletter_subscriber WHERE id = :id', ['id' => $id]));
    }
}
