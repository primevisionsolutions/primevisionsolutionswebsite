<?php

declare(strict_types=1);

namespace App\Tests\Functional\Shared;

use App\Core\Console\ConsoleOutput;
use App\Shared\Command\ImportLegacyCommand;
use App\Tests\Functional\FunctionalTestCase;
use php_user_filter;

/**
 * Vérifie sur des données inventées la reprise à blanc et réelle, la copie des CV, l'idempotence et les anciens liens newsletter.
 */
final class ImportLegacyCommandTest extends FunctionalTestCase
{
    private const string TEST_CV_NAME = 'cv-20261220-fedcba9876543210fedcba98.pdf';

    private const string MISSING_CV_NAME = 'cv-20261221-00112233445566778899aabb.pdf';

    private string $legacyCvRoot = '';

    protected function setUp(): void
    {
        $this->bootKernel();
        $this->legacyCvRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pv-legacy-cv-' . bin2hex(random_bytes(5));
        mkdir($this->legacyCvRoot . '/data/careers/cv', 0777, true);
        file_put_contents($this->legacyCvRoot . '/data/careers/cv/' . self::TEST_CV_NAME, "%PDF-1.4\ndocument-fictif");

        $this->resetTablesAndSeedLegacyFixture();
    }

    protected function tearDown(): void
    {
        $this->db->execute('DROP TABLE IF EXISTS contact_requests');
        $this->db->execute('DROP TABLE IF EXISTS career_applications');
        $this->db->execute('DROP TABLE IF EXISTS newsletter_subscribers');
        $this->db->execute('DELETE FROM `lead`');
        $this->db->execute('DELETE FROM job_application');
        $this->db->execute('DELETE FROM newsletter_subscriber');

        $copiedCv = dirname(__DIR__, 3) . '/var/storage/cv/' . self::TEST_CV_NAME;
        if (is_file($copiedCv)) {
            @unlink($copiedCv);
        }
        $this->removeDirectory($this->legacyCvRoot);
    }

    public function testDryRunExecuteIdempotenceOldLinksAndZeroPersonalDataInOutput(): void
    {
        $dbName = (string) ($_SERVER['DB_NAME'] ?? getenv('DB_NAME'));
        /** @var ImportLegacyCommand $command */
        $command = $this->container->get(ImportLegacyCommand::class);

        self::assertSame('app:import:legacy', $command->name());
        self::assertNotSame('', $command->description());

        [$dryExit, $dryReport] = $this->runCapturingStdout(fn (): int => $command->run([
            '--db-name=' . $dbName,
            '--cv-dir=' . $this->legacyCvRoot,
        ], new ConsoleOutput()));

        self::assertSame(0, $dryExit);
        self::assertStringContainsString('Mode : À BLANC', $dryReport);
        self::assertStringContainsString('4 lue(s), 3 à écrire, 1 ignorée(s)', $dryReport);
        self::assertStringContainsString('2 attendu(s), 1 prêt(s) à copier, 0 déjà présent(s), 1 introuvable(s)', $dryReport);
        $this->assertNoPersonalDataInText($dryReport);

        self::assertSame(0, $this->countRows('lead'));
        self::assertSame(0, $this->countRows('job_application'));
        self::assertSame(0, $this->countRows('newsletter_subscriber'));
        self::assertFileDoesNotExist(dirname(__DIR__, 3) . '/var/storage/cv/' . self::TEST_CV_NAME);

        [$execExit, $execReport] = $this->runCapturingStdout(fn (): int => $command->run([
            '--db-name=' . $dbName,
            '--cv-dir=' . $this->legacyCvRoot,
            '--execute',
        ], new ConsoleOutput()));

        self::assertSame(0, $execExit);
        self::assertStringContainsString('Mode : EXÉCUTION', $execReport);
        self::assertStringContainsString('2 attendu(s), 1 copié(s), 0 déjà présent(s), 1 introuvable(s)', $execReport);
        $this->assertNoPersonalDataInText($execReport);

        self::assertSame(3, $this->countRows('lead'));
        self::assertSame(2, $this->countRows('job_application'));
        self::assertSame(2, $this->countRows('newsletter_subscriber'));
        self::assertFileExists(dirname(__DIR__, 3) . '/var/storage/cv/' . self::TEST_CV_NAME);

        $shortlisted = $this->db->fetchOne('SELECT status, offer_id FROM job_application WHERE reference = :r', ['r' => 'CAND-20261220-AA11']);
        self::assertNotNull($shortlisted);
        self::assertSame('to_call', $shortlisted['status']);
        self::assertNotNull($shortlisted['offer_id']);

        $hired = $this->db->fetchOne('SELECT status, offer_id FROM job_application WHERE reference = :r', ['r' => 'CAND-20261221-BB22']);
        self::assertNotNull($hired);
        self::assertSame('accepted', $hired['status']);
        self::assertNull($hired['offer_id']);

        $unsubToken = str_repeat('abcdef', 8);
        $confirmToken = str_repeat('123456', 8);
        $this->verifyLegacyNewsletterLinksWork($unsubToken, $confirmToken);

        [$rerunExit, $rerunReport] = $this->runCapturingStdout(fn (): int => $command->run([
            '--db-name=' . $dbName,
            '--cv-dir=' . $this->legacyCvRoot,
            '--execute',
        ], new ConsoleOutput()));

        self::assertSame(0, $rerunExit);
        self::assertStringContainsString('0 écrites', $rerunReport);
        self::assertStringContainsString('1 déjà présent(s)', $rerunReport);
        $this->assertNoPersonalDataInText($rerunReport);
        self::assertSame(3, $this->countRows('lead'));
        self::assertSame(2, $this->countRows('job_application'));
        self::assertSame(2, $this->countRows('newsletter_subscriber'));
    }

    private function verifyLegacyNewsletterLinksWork(string $unsubToken, string $confirmToken): void
    {
        $unsubPage = $this->get('/newsletter', ['a' => 'unsub', 't' => $unsubToken]);
        self::assertSame(200, $unsubPage->statusCode());
        self::assertStringContainsString('/newsletter/desinscription', $unsubPage->content());

        $unsubPost = $this->post('/newsletter/desinscription', [
            '_form' => 'newsletter_link',
            '_token' => $this->csrfToken('newsletter_link'),
            't' => $unsubToken,
        ]);
        self::assertSame(303, $unsubPost->statusCode());

        $sub1 = $this->db->fetchOne('SELECT status FROM newsletter_subscriber WHERE email = :e', ['e' => 'lecteur.un@fictif.invalid']);
        self::assertNotNull($sub1);
        self::assertSame('unsubscribed', $sub1['status']);

        $confirmPost = $this->post('/newsletter/confirmation', [
            '_form' => 'newsletter_link',
            '_token' => $this->csrfToken('newsletter_link'),
            't' => $confirmToken,
        ]);
        self::assertSame(303, $confirmPost->statusCode());

        $sub2 = $this->db->fetchOne('SELECT status FROM newsletter_subscriber WHERE email = :e', ['e' => 'lecteur.deux@fictif.invalid']);
        self::assertNotNull($sub2);
        self::assertSame('confirmed', $sub2['status']);
    }

    private function resetTablesAndSeedLegacyFixture(): void
    {
        $this->db->execute('DELETE FROM `lead`');
        $this->db->execute('DELETE FROM job_application');
        $this->db->execute('DELETE FROM newsletter_subscriber');
        $this->db->execute('DROP TABLE IF EXISTS contact_requests');
        $this->db->execute('DROP TABLE IF EXISTS career_applications');
        $this->db->execute('DROP TABLE IF EXISTS newsletter_subscribers');

        $this->db->execute(
            "CREATE TABLE contact_requests (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(190) NOT NULL,
                email VARCHAR(254) NOT NULL,
                phone VARCHAR(50) NULL,
                company VARCHAR(190) NULL,
                subject VARCHAR(255) NULL,
                message TEXT NOT NULL,
                service_code VARCHAR(60) NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'new',
                consent_at DATETIME NULL,
                internal_notes TEXT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        );

        $this->db->execute(
            "INSERT INTO contact_requests (name, email, phone, company, subject, message, service_code, status, consent_at, created_at, updated_at) VALUES
             ('Claire Moreau-Fictive', 'claire.fictive@atelier-fictif.invalid', '06 11 22 33 44', 'Atelier Fictif', 'Demande de devis : Sites web', 'Refonte vitrine complète.', 'web', 'new', '2026-12-10 10:00:00', '2026-12-10 10:00:00', '2026-12-10 10:00:00'),
             ('Marc Delmas-Fictif', 'marc.fictif@negoce-fictif.invalid', NULL, 'Négoce Fictif', 'Estimation simulateur (EST-20261215-BEEF) : Boutiques', 'Estimation boutique', 'shop', 'quote_sent', '2026-12-15 14:00:00', '2026-12-15 14:00:00', '2026-12-15 15:00:00'),
             ('Nadia Benali-Fictive', 'nadia.fictive@conseil-fictif.invalid', '01 44 55 66 77', NULL, 'Rendez-vous demandé : Assistants IA', 'Demande de rendez-vous via l’assistant', 'ai', 'in_progress', '2026-12-18 09:30:00', '2026-12-18 09:30:00', '2026-12-18 09:30:00'),
             ('Entrée Invalide', 'pas-un-email', NULL, NULL, 'Sujet', 'Message test', 'web', 'new', '2026-12-19 09:00:00', '2026-12-19 09:00:00', '2026-12-19 09:00:00')",
        );

        $this->db->execute(
            "CREATE TABLE career_applications (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                reference VARCHAR(40) NOT NULL,
                offer_id BIGINT UNSIGNED DEFAULT NULL,
                offer_slug VARCHAR(120) NOT NULL,
                offer_title VARCHAR(180) NOT NULL,
                offer_ref VARCHAR(40) NOT NULL DEFAULT '',
                civility VARCHAR(12) NOT NULL DEFAULT '',
                last_name VARCHAR(100) NOT NULL,
                first_name VARCHAR(100) NOT NULL,
                email VARCHAR(254) NOT NULL,
                phone VARCHAR(50) NOT NULL,
                message TEXT DEFAULT NULL,
                cv_original_name VARCHAR(255) NOT NULL,
                cv_stored_name VARCHAR(255) NOT NULL,
                cv_mime VARCHAR(120) NOT NULL,
                cv_size INT UNSIGNED NOT NULL DEFAULT 0,
                lang_code VARCHAR(10) NOT NULL DEFAULT 'fr',
                status VARCHAR(30) NOT NULL DEFAULT 'new',
                internal_notes TEXT DEFAULT NULL,
                admin_mail_sent TINYINT(1) NOT NULL DEFAULT 0,
                candidate_mail_sent TINYINT(1) NOT NULL DEFAULT 0,
                consent_at DATETIME DEFAULT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        );

        $this->db->execute(
            "INSERT INTO career_applications (reference, offer_id, offer_slug, offer_title, offer_ref, civility, last_name, first_name, email, phone, message, cv_original_name, cv_stored_name, cv_mime, cv_size, status, admin_mail_sent, candidate_mail_sent, consent_at, created_at, updated_at) VALUES
             ('CAND-20261220-AA11', 999, 'developpeur-senior-php-symfony', 'Développeur PHP', 'REF-PHP', 'M.', 'Garnier-Fictif', 'Julien-Fictif', 'julien.fictif@candidat.invalid', '06 99 88 77 66', 'Motivation', 'CV-Julien-Garnier-Fictif.pdf', :cv1, 'application/pdf', 1200, 'shortlisted', 1, 1, '2026-12-20 11:00:00', '2026-12-20 11:00:00', '2026-12-20 11:00:00'),
             ('CAND-20261221-BB22', 888, 'offre-ancienne-supprimee', 'Ancien Poste', 'REF-OLD', 'Mme', 'Leroy-Fictive', 'Sophie-Fictive', 'sophie.fictive@candidat.invalid', '06 55 44 33 22', NULL, 'CV-Sophie-Leroy-Fictive.pdf', :cv2, 'application/pdf', 1400, 'hired', 1, 0, '2026-12-21 16:00:00', '2026-12-21 16:00:00', '2026-12-21 16:00:00')",
            ['cv1' => self::TEST_CV_NAME, 'cv2' => self::MISSING_CV_NAME],
        );

        $this->db->execute(
            "CREATE TABLE newsletter_subscribers (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(254) NOT NULL UNIQUE,
                token CHAR(48) NOT NULL UNIQUE,
                status VARCHAR(30) NOT NULL DEFAULT 'pending',
                source VARCHAR(40) NOT NULL DEFAULT 'site',
                consent_at DATETIME NULL,
                confirmed_at DATETIME NULL,
                unsubscribed_at DATETIME NULL,
                last_sent_at DATETIME NULL,
                created_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        );

        $recentUtc = gmdate('Y-m-d H:i:s', time() - 3600);
        $this->db->execute(
            "INSERT INTO newsletter_subscribers (email, token, status, source, consent_at, confirmed_at, last_sent_at, created_at) VALUES
             ('lecteur.un@fictif.invalid', :t1, 'confirmed', 'site', '2026-12-05 08:00:00', '2026-12-05 08:05:00', '2026-12-05 08:00:00', '2026-12-05 08:00:00'),
             ('lecteur.deux@fictif.invalid', :t2, 'pending', 'page', :recent1, NULL, :recent2, :recent3),
             ('sans.date@fictif.invalid', :t3, 'confirmed', 'site', NULL, NULL, NULL, '2026-12-01 08:00:00')",
            [
                't1' => str_repeat('abcdef', 8),
                't2' => str_repeat('123456', 8),
                't3' => str_repeat('998877', 8),
                'recent1' => $recentUtc,
                'recent2' => $recentUtc,
                'recent3' => $recentUtc,
            ],
        );
    }

    private function assertNoPersonalDataInText(string $report): void
    {
        $forbidden = [
            'Claire', 'Moreau-Fictive', 'claire.fictive', 'Atelier Fictif', '06 11 22 33 44',
            'Marc', 'Delmas-Fictif', 'marc.fictif', 'Négoce Fictif',
            'Nadia', 'Benali-Fictive', 'nadia.fictive', '01 44 55 66 77',
            'Julien-Fictif', 'Garnier-Fictif', 'julien.fictif', 'CV-Julien-Garnier-Fictif.pdf',
            'Sophie-Fictive', 'Leroy-Fictive', 'sophie.fictive', 'CV-Sophie-Leroy-Fictive.pdf',
            'lecteur.un@fictif.invalid', 'lecteur.deux@fictif.invalid', 'sans.date@fictif.invalid',
            'pas-un-email',
        ];
        foreach ($forbidden as $pii) {
            self::assertStringNotContainsString($pii, $report, 'Fuite de donnée personnelle dans le rapport : ' . $pii);
        }
    }

    private function countRows(string $table): int
    {
        $row = $this->db->fetchOne('SELECT COUNT(*) AS n FROM `' . $table . '`');

        return (int) ($row['n'] ?? 0);
    }

    /**
     * @param callable(): int $run
     * @return array{0: int, 1: string}
     */
    private function runCapturingStdout(callable $run): array
    {
        if (!in_array('pv.stdout.capture', stream_get_filters(), true)) {
            stream_filter_register('pv.stdout.capture', StdoutCaptureFilter::class);
        }
        StdoutCaptureFilter::$buffer = '';
        $filter = stream_filter_append(STDOUT, 'pv.stdout.capture', STREAM_FILTER_WRITE);
        try {
            $code = $run();
        } finally {
            if (is_resource($filter)) {
                stream_filter_remove($filter);
            }
        }

        return [$code, StdoutCaptureFilter::$buffer];
    }

    private function removeDirectory(string $dir): void
    {
        if ($dir === '' || !is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $full = $dir . DIRECTORY_SEPARATOR . $entry;
            is_dir($full) ? $this->removeDirectory($full) : @unlink($full);
        }
        @rmdir($dir);
    }
}

/**
 * Filtre de flux temporaire permettant aux tests de capturer les écritures ConsoleOutput sur STDOUT.
 */
final class StdoutCaptureFilter extends php_user_filter
{
    public static string $buffer = '';

    public function filter($in, $out, &$consumed, bool $closing): int
    {
        while ($bucket = stream_bucket_make_writeable($in)) {
            self::$buffer .= $bucket->data;
            $consumed += (int) $bucket->datalen;
        }

        return PSFS_PASS_ON;
    }
}
