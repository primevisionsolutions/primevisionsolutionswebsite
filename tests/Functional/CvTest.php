<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use CURLFile;

/**
 * Vérifie l'envoi réel de CV (valide, faux PDF, trop lourd) et le contrôle d'accès au téléchargement.
 */
final class CvTest extends FunctionalTestCase
{
    private HttpTestServer $server;

    /** @var list<string> */
    private array $tempFiles = [];

    /** @var list<string> */
    private array $storedCvNames = [];

    private ?int $editorId = null;

    protected function setUp(): void
    {
        $this->bootKernel();
        $this->clearRateLimits();
        $this->server = new HttpTestServer();
        $this->server->start();
    }

    protected function tearDown(): void
    {
        $this->server->stop();
        $rows = $this->db->fetchAll("SELECT cv_stored_name FROM job_application WHERE email LIKE 'cv_test_%@example.invalid'");
        foreach ($rows as $row) {
            $name = (string) ($row['cv_stored_name'] ?? '');
            if ($name !== '' && !in_array($name, $this->storedCvNames, true)) {
                $this->storedCvNames[] = $name;
            }
        }
        foreach ($this->storedCvNames as $name) {
            $path = dirname(__DIR__, 2) . '/var/storage/cv/' . $name;
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->db->execute("DELETE FROM job_application WHERE email LIKE 'cv_test_%@example.invalid'");
        if ($this->editorId !== null) {
            $this->db->execute('DELETE FROM account WHERE id = :id', ['id' => $this->editorId]);
        }
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
            $dir = dirname($file);
            if (is_dir($dir)) {
                @rmdir($dir);
            }
        }
        $this->clearRateLimits();
    }

    public function testValidPdfUploadFakePdfTooLargeAndProtectedDownload(): void
    {
        $offer = $this->db->fetchOne("SELECT slug FROM job_offer WHERE status = 'published' AND published_at <= UTC_TIMESTAMP() LIMIT 1");
        self::assertNotNull($offer);
        $path = '/carrieres/' . $offer['slug'];

        $page = $this->server->request('GET', $path);
        self::assertSame(200, $page['status']);
        $csrf = $this->server->extractCsrfToken($page['body'], 'career_apply');
        self::assertNotSame('', $csrf, 'Jeton CSRF absent de la page offre.');

        $basePost = [
            '_form' => 'career_apply',
            '_token' => $csrf,
            'prenom' => 'Camille',
            'nom' => 'Testeur',
            'telephone' => '0612345678',
            'message' => 'Candidature de test fonctionnel.',
            'consentement' => '1',
        ];

        // 1. Mauvais type renommé en .pdf -> 422
        $fakeEmail = 'cv_test_fake_' . bin2hex(random_bytes(4)) . '@example.invalid';
        $fakeFile = $this->writeTempFile('<html><script>alert(1)</script></html>', 'faux.pdf');
        $fakeRes = $this->server->request('POST', $path, array_merge($basePost, [
            'email' => $fakeEmail,
            'cv' => new CURLFile($fakeFile, 'application/pdf', 'faux.pdf'),
        ]), true);
        self::assertSame(422, $fakeRes['status'], 'Un faux PDF doit être refusé (422).');
        self::assertNull($this->db->fetchOne('SELECT id FROM job_application WHERE email = :e', ['e' => $fakeEmail]));

        // 2. Fichier trop lourd (> 5 Mo) -> 422
        $bigEmail = 'cv_test_big_' . bin2hex(random_bytes(4)) . '@example.invalid';
        $bigFile = $this->writeTempFile("%PDF-1.4\n" . str_repeat('0', 5_243_000), 'gros.pdf');
        $bigRes = $this->server->request('POST', $path, array_merge($basePost, [
            'email' => $bigEmail,
            'cv' => new CURLFile($bigFile, 'application/pdf', 'gros.pdf'),
        ]), true);
        self::assertSame(422, $bigRes['status'], 'Un CV > 5 Mo doit être refusé (422).');
        self::assertNull($this->db->fetchOne('SELECT id FROM job_application WHERE email = :e', ['e' => $bigEmail]));

        // 3. Bon PDF -> 303 + fichier stocké hors public/
        $okEmail = 'cv_test_ok_' . bin2hex(random_bytes(4)) . '@example.invalid';
        $pdfContent = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n";
        $okFile = $this->writeTempFile($pdfContent, 'cv-valide.pdf');
        $okRes = $this->server->request('POST', $path, array_merge($basePost, [
            'email' => $okEmail,
            'cv' => new CURLFile($okFile, 'application/pdf', 'cv-valide.pdf'),
        ]), true);
        self::assertSame(303, $okRes['status'], 'Un CV PDF valide doit réussir (303).');

        $appRow = $this->db->fetchOne('SELECT id, cv_stored_name FROM job_application WHERE email = :e', ['e' => $okEmail]);
        self::assertNotNull($appRow);
        $appId = (int) $appRow['id'];
        $storedName = (string) $appRow['cv_stored_name'];
        $this->storedCvNames[] = $storedName;
        self::assertFileExists(dirname(__DIR__, 2) . '/var/storage/cv/' . $storedName);

        // 4. Accès sans connexion -> 302 vers /admin/connexion
        $this->server->resetCookies();
        $anonRes = $this->server->request('GET', '/admin/candidatures/' . $appId . '/cv');
        self::assertSame(302, $anonRes['status']);
        self::assertSame('/admin/connexion', $anonRes['headers']['location'] ?? null);

        // 5. Accès connecté en éditeur -> 200 application/pdf
        $this->loginAsTemporaryEditor();
        $authRes = $this->server->request('GET', '/admin/candidatures/' . $appId . '/cv');
        self::assertSame(200, $authRes['status']);
        self::assertStringContainsString('application/pdf', $authRes['headers']['content-type'] ?? '');
        self::assertStringStartsWith('%PDF-1.4', $authRes['body']);
    }

    private function loginAsTemporaryEditor(): void
    {
        $email = 'cv_editor_' . bin2hex(random_bytes(4)) . '@example.invalid';
        $password = 'EditorPass123456!';
        $this->db->execute(
            'INSERT INTO account (email, display_name, password, role, is_active, created_at, updated_at)
             VALUES (:e, :n, :h, :r, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            ['e' => $email, 'n' => 'Editeur CV', 'h' => password_hash($password, PASSWORD_DEFAULT), 'r' => 'editor'],
        );
        $this->editorId = $this->db->lastInsertId();

        $loginPage = $this->server->request('GET', '/admin/connexion');
        $csrf = $this->server->extractCsrfToken($loginPage['body'], 'admin_login');
        $submit = $this->server->request('POST', '/admin/connexion', [
            '_form' => 'admin_login',
            '_token' => $csrf,
            'email' => $email,
            'password' => $password,
        ]);
        self::assertSame(302, $submit['status'], 'Connexion éditeur échouée.');
    }

    private function writeTempFile(string $content, string $filename): string
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pv_cv_' . bin2hex(random_bytes(6));
        mkdir($dir, 0777, true);
        $path = $dir . DIRECTORY_SEPARATOR . $filename;
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return $path;
    }
}
