<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Career\Contract\CvStorageInterface;
use App\Career\Controller\Admin\JobApplicationController;
use App\Career\Repository\JobApplicationRepository;
use App\Career\Service\CvStorage;
use App\Core\Http\HttpException;
use App\Core\Log\Logger;
use App\Core\Security\AccountRole;
use App\Tests\Functional\AdminFunctionalTestCase;
use ReflectionProperty;

/**
 * Vérifie le dashboard des candidatures (liste, fiche, statut, notes, CV, export CSV, droits de suppression et CSRF).
 */
final class AdminApplicationTest extends AdminFunctionalTestCase
{
    /** @var list<string> */
    private array $emailsToClean = [];
    private ?string $cvFilePath = null;
    private string $tempCvDir = '';

    protected function setUp(): void
    {
        $this->setUpAdmin();
        $this->tempCvDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pv_test_cv_' . bin2hex(random_bytes(6));
        mkdir($this->tempCvDir, 0777, true);
        $property = new ReflectionProperty($this->container, 'instances');
        /** @var array<string, object> $instances */
        $instances = $property->getValue($this->container);
        $instances[CvStorageInterface::class] = new CvStorage($this->tempCvDir, $this->container->get(Logger::class));
        $property->setValue($this->container, $instances);
    }

    protected function tearDown(): void
    {
        foreach ($this->emailsToClean as $email) {
            $this->db->execute('DELETE FROM job_application WHERE email = :e', ['e' => $email]);
        }
        $this->emailsToClean = [];
        if ($this->cvFilePath !== null && is_file($this->cvFilePath)) {
            @unlink($this->cvFilePath);
        }
        $this->cvFilePath = null;
        if ($this->tempCvDir !== '' && is_dir($this->tempCvDir)) {
            $entries = glob($this->tempCvDir . DIRECTORY_SEPARATOR . '*');
            if (is_array($entries)) {
                foreach ($entries as $entry) {
                    if (is_file($entry)) {
                        @unlink($entry);
                    }
                }
            }
            @rmdir($this->tempCvDir);
            $this->tempCvDir = '';
        }
        $this->tearDownAdmin();
    }

    public function testListShowStatusNotesExportDownloadDeleteAndProtections(): void
    {
        $cvName = sprintf('cv-%s-%s.pdf', gmdate('Ymd'), bin2hex(random_bytes(12)));
        $cvDir = $this->resolveCvDir();
        if (!is_dir($cvDir)) {
            mkdir($cvDir, 0750, true);
        }
        $this->cvFilePath = $cvDir . DIRECTORY_SEPARATOR . $cvName;
        file_put_contents($this->cvFilePath, '%PDF-1.4 test');

        $email = 'cand_adm_' . bin2hex(random_bytes(4)) . '@example.invalid';
        $this->emailsToClean[] = $email;
        $ref = 'CAN-' . strtoupper(bin2hex(random_bytes(4)));
        $id = $this->container->get(JobApplicationRepository::class)->insert([
            'reference' => $ref,
            'offer_id' => null,
            'offer_title' => 'Développeur Test',
            'offer_ref' => 'OFF-TEST',
            'civility' => 'M.',
            'first_name' => 'Jean',
            'last_name' => 'Testeur',
            'email' => $email,
            'phone' => '+33600000000',
            'message' => 'Motivation de test.',
            'cv_stored_name' => $cvName,
            'cv_original_name' => 'cv.pdf',
            'cv_mime' => 'application/pdf',
            'cv_size' => 13,
            'status' => 'new',
            'consent_at' => gmdate('Y-m-d H:i:s'),
        ]);

        $this->assertUnauthenticatedRedirects('GET', '/admin/candidatures');
        $this->assertUnauthenticatedRedirects('POST', "/admin/candidatures/$id");
        $this->assertCsrfRejected("/admin/candidatures/$id", ['action' => 'status', 'status' => 'to_call']);
        $this->assertRouteRole('admin_applications_index', AccountRole::Editor);
        $this->assertRouteRole('admin_applications_update', AccountRole::Editor);

        $controller = $this->container->get(JobApplicationController::class);
        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/candidatures', ['q' => $email])));
        $this->assertHtmlOk($controller->show($this->makeRequest('GET', "/admin/candidatures/$id"), ['id' => (string) $id]));

        $csv = $controller->export($this->makeRequest('GET', '/admin/candidatures/export', ['q' => $email]));
        self::assertSame(200, $csv->statusCode());
        self::assertStringContainsString($ref, $csv->content());

        $cvResp = $controller->downloadCv($this->makeRequest('GET', "/admin/candidatures/$id/cv"), ['id' => (string) $id]);
        self::assertSame(200, $cvResp->statusCode());

        self::assertSame(400, $controller->update($this->makeRequest('POST', "/admin/candidatures/$id", [], ['action' => 'inconnue']), ['id' => (string) $id])->statusCode());

        $statusRes = $controller->update($this->makeRequest('POST', "/admin/candidatures/$id", [], [
            'action' => 'status',
            'status' => 'to_call',
            'internal_notes' => 'Profil intéressant.',
        ]), ['id' => (string) $id]);
        self::assertSame(302, $statusRes->statusCode());
        $row = $this->db->fetchOne('SELECT status, internal_notes FROM job_application WHERE id = :id', ['id' => $id]);
        self::assertSame('to_call', $row['status'] ?? null);
        self::assertSame('Profil intéressant.', $row['internal_notes'] ?? null);

        $notesRes = $controller->update($this->makeRequest('POST', "/admin/candidatures/$id", [], [
            'action' => 'notes',
            'internal_notes' => 'Entretien planifié.',
        ]), ['id' => (string) $id]);
        self::assertSame(302, $notesRes->statusCode());
        self::assertSame('Entretien planifié.', $this->db->fetchOne('SELECT internal_notes FROM job_application WHERE id = :id', ['id' => $id])['internal_notes'] ?? null);

        // Éditeur interdit en suppression
        $this->actAs($this->editor);
        try {
            $controller->update($this->makeRequest('POST', "/admin/candidatures/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
            self::fail('Un éditeur ne doit pas supprimer une candidature.');
        } catch (HttpException $e) {
            self::assertSame(403, $e->statusCode());
        }

        // Suppression admin retire la ligne et le CV
        $this->actAs($this->admin);
        $deleted = $controller->update($this->makeRequest('POST', "/admin/candidatures/$id", [], ['action' => 'delete']), ['id' => (string) $id]);
        self::assertSame(302, $deleted->statusCode());
        self::assertNull($this->db->fetchOne('SELECT id FROM job_application WHERE id = :id', ['id' => $id]));
        self::assertFileDoesNotExist($this->cvFilePath);
        $this->cvFilePath = null;
    }

    private function resolveCvDir(): string
    {
        return $this->tempCvDir;
    }
}
