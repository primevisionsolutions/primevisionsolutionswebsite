<?php

declare(strict_types=1);

namespace App\Tests\Functional\Career;

use App\Career\Contract\CvStorageInterface;
use App\Career\Repository\JobOfferRepository;
use App\Career\Service\CvStorage;
use App\Core\Http\Request;
use App\Core\Http\UploadedFile;
use App\Core\Log\Logger;
use App\Tests\Functional\AdminFunctionalTestCase;
use App\Tests\Support\Fakes;
use ReflectionProperty;

/**
 * Socle carrières : offres temporaires, CV temporaires et nettoyage.
 */
abstract class CareerTestCase extends AdminFunctionalTestCase
{
    /** @var list<int> */
    private array $offerIds = [];

    /** @var list<string> */
    private array $files = [];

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
        Fakes::acceptUploads();
    }

    protected function tearDown(): void
    {
        Fakes::reset();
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
        $this->db->execute("DELETE FROM job_application WHERE email LIKE '%@career.invalid'");
        foreach ($this->offerIds as $id) {
            $this->db->execute('DELETE FROM job_offer WHERE id = :id', ['id' => $id]);
        }
        $this->db->execute("DELETE FROM job_offer WHERE slug LIKE 't-%'");
        $this->db->execute("DELETE FROM redirect WHERE from_path LIKE '/carrieres/t-%'");
        foreach ($this->files as $file) {
            @unlink($file);
        }
        $this->tearDownAdmin();
    }

    protected function makeOffer(string $status = 'published', string $publishedAt = '2020-01-01 00:00:00', bool $translated = true): string
    {
        $slug = 't-offre-' . bin2hex(random_bytes(5));
        $this->db->execute(
            'INSERT INTO job_offer (slug, reference, skills, is_featured, status, published_at, is_indexable, ever_published, version, created_at, updated_at)
             VALUES (:s, :r, \'PHP, SQL\', 0, :st, :p, 1, 1, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            ['s' => $slug, 'r' => 'REF-T', 'st' => $status, 'p' => $status === 'draft' ? null : $publishedAt],
        );
        $id = $this->db->lastInsertId();
        $this->offerIds[] = $id;
        if ($translated) {
            $this->db->execute(
                "INSERT INTO job_offer_translation (job_offer_id, locale, title, department, contract_type, location, remote_policy, work_hours,
                    salary, experience, summary, description_html, missions_json, profile_json, benefits_json, created_at, updated_at)
                 VALUES (:id, 'fr', 'Développeur — H/F', 'Développement', 'CDI', 'Paris (8e)', '2 jours', 'Temps plein',
                    '40 k€', '3 ans', 'Résumé.', '<p>Texte.</p>', '[\"Coder\"]', '[\"Curieux\"]', '[\"Tickets\"]', UTC_TIMESTAMP(), UTC_TIMESTAMP())",
                ['id' => $id],
            );
        }

        return $slug;
    }

    protected function offerId(string $slug): int
    {
        $offer = $this->container->get(JobOfferRepository::class)->findBySlug($slug);
        self::assertNotNull($offer);

        return $offer->id;
    }

    protected function tempFile(string $content): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'pv_cv_');
        file_put_contents($path, $content);
        $this->files[] = $path;

        return $path;
    }

    protected function cv(string $name = 'cv.pdf', string $content = "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF", int $error = UPLOAD_ERR_OK): UploadedFile
    {
        return new UploadedFile($name, $this->tempFile($content), 'application/pdf', strlen($content), $error);
    }

    /**
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    protected function applicationPost(array $post = []): array
    {
        return $post + [
            'civilite' => 'mme',
            'prenom' => 'Camille',
            'nom' => 'Essai',
            'email' => 'c_' . bin2hex(random_bytes(4)) . '@career.invalid',
            'telephone' => '06 12 34 56 78',
            'message' => "Bonjour,\r\nvoici ma candidature.",
            'consentement' => '1',
        ];
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, mixed> $query
     */
    protected function request(string $method = 'GET', array $post = [], array $query = [], ?UploadedFile $cv = null): Request
    {
        return new Request($method, '/x', $query, $post, files: $cv === null ? [] : ['cv' => $cv], remoteAddr: '127.0.0.1');
    }
}
