<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Core\Security\AccountRole;
use App\Lead\Controller\Admin\LeadController;
use App\Lead\Form\ContactRequestForm;
use App\Tests\Functional\AdminFunctionalTestCase;

/**
 * Vérifie le dashboard des demandes de devis (liste, export CSV, statut, notes, CSRF) et ContactRequestForm.
 */
final class AdminLeadTest extends AdminFunctionalTestCase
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
            $this->db->execute('DELETE FROM `lead` WHERE email = :e', ['e' => $email]);
        }
        $this->emailsToClean = [];
        $this->tearDownAdmin();
    }

    public function testListShowStatusNotesExportAndProtections(): void
    {
        $email = 'lead_adm_' . bin2hex(random_bytes(4)) . '@example.invalid';
        $this->emailsToClean[] = $email;
        $ref = 'DEV-' . strtoupper(bin2hex(random_bytes(4)));
        $this->db->execute(
            "INSERT INTO `lead` (reference, source, status, name, email, message, details, consent_at, locale, created_at, updated_at)
             VALUES (:r, 'contact', 'new', 'Client Test', :e, 'Demande de test admin.', '{}', UTC_TIMESTAMP(), 'fr', UTC_TIMESTAMP(), UTC_TIMESTAMP())",
            ['r' => $ref, 'e' => $email],
        );
        $id = $this->db->lastInsertId();

        $this->assertUnauthenticatedRedirects('GET', '/admin/demandes');
        $this->assertUnauthenticatedRedirects('POST', "/admin/demandes/$id");
        $this->assertCsrfRejected("/admin/demandes/$id", ['action' => 'status', 'status' => 'in_progress']);
        $this->assertRouteRole('admin_leads_index', AccountRole::Editor);

        $controller = $this->container->get(LeadController::class);
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/demandes', ['q' => $email])));
        $this->assertHtmlOk($controller->show($this->makeRequest('GET', "/admin/demandes/$id"), ['id' => (string) $id]));

        $csv = $controller->export($this->makeRequest('GET', '/admin/demandes/export', ['q' => $email]));
        self::assertSame(200, $csv->statusCode());
        self::assertStringContainsString($ref, $csv->content());

        self::assertSame(400, $controller->update($this->makeRequest('POST', "/admin/demandes/$id", [], ['action' => 'inconnue']), ['id' => (string) $id])->statusCode());

        // Statut + notes
        $statusRes = $controller->update($this->makeRequest('POST', "/admin/demandes/$id", [], [
            'action' => 'status',
            'status' => 'in_progress',
            'internal_notes' => 'Rappelé le matin.',
        ]), ['id' => (string) $id]);
        self::assertSame(302, $statusRes->statusCode());
        $row = $this->db->fetchOne('SELECT status, internal_notes FROM `lead` WHERE id = :id', ['id' => $id]);
        self::assertSame('in_progress', $row['status'] ?? null);
        self::assertSame('Rappelé le matin.', $row['internal_notes'] ?? null);

        // Mise à jour des notes seules
        $notesRes = $controller->update($this->makeRequest('POST', "/admin/demandes/$id", [], [
            'action' => 'notes',
            'internal_notes' => 'Devis envoyé.',
        ]), ['id' => (string) $id]);
        self::assertSame(302, $notesRes->statusCode());
        self::assertSame('Devis envoyé.', $this->db->fetchOne('SELECT internal_notes FROM `lead` WHERE id = :id', ['id' => $id])['internal_notes'] ?? null);
    }

    public function testContactFormRejectsInvalidInputs(): void
    {
        $form = $this->container->get(ContactRequestForm::class);
        $invalid = $this->makeRequest('POST', '/contact', [], [
            'service' => 'inconnu',
            'message' => 'court',
            'nom' => '',
            'email' => 'pas-un-email',
            'tel' => 'abc',
            'site' => 'javascript:alert(1)',
        ]);
        $result = $form->handle($invalid);
        self::assertFalse($result->isValid());
        $errors = $result->errors();
        self::assertArrayHasKey('service', $errors);
        self::assertArrayHasKey('message', $errors);
        self::assertArrayHasKey('nom', $errors);
        self::assertArrayHasKey('email', $errors);
        self::assertArrayHasKey('consentement', $errors);
    }
}
