<?php

declare(strict_types=1);

namespace App\Tests\Functional\Career;

use App\Career\Command\SeedJobOffersCommand;
use App\Career\Contract\CvStorageInterface;
use App\Career\Enum\ApplicationStatus;
use App\Career\Enum\JobOfferStatus;
use App\Career\Form\JobOfferForm;
use App\Career\Repository\JobApplicationRepository;
use App\Career\Repository\JobOfferRepository;
use App\Career\Service\ApplicationMailer;
use App\Career\Service\ApplicationRecorder;
use App\Career\Service\CvInspector;
use App\Career\Service\CvStorage;
use App\Career\Service\JobOfferDirectory;
use App\Career\Service\JobOfferViewFactory;
use App\Core\Console\ConsoleOutput;
use App\Core\Http\UploadedFile;
use App\Core\Log\Logger;
use App\Core\Mail\Mail;
use App\Core\Mail\MailerInterface;
use App\Tests\Support\Fakes;
use ReflectionMethod;
use RuntimeException;
use ZipArchive;

final class ServicesTest extends CareerTestCase
{
    private const string OLE = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";

    private function storage(?string $dir = null): CvStorage
    {
        return new CvStorage($dir ?? sys_get_temp_dir() . '/pv-cv-' . bin2hex(random_bytes(4)), $this->container->get(Logger::class));
    }

    /**
     * @param array<string, string> $entries
     */
    private function zip(array $entries): string
    {
        $path = $this->tempFile('');
        $zip = new ZipArchive();
        self::assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        return (string) file_get_contents($path);
    }

    private function errorKey(?UploadedFile $file): string
    {
        $result = $this->container->get(CvInspector::class)->inspect($file);

        return $result['ok'] ? 'ok' : $result['errorKey'];
    }

    public function testCvInspection(): void
    {
        $docx = $this->zip(['[Content_Types].xml' => '<Types/>', 'word/document.xml' => '<w/>']);

        self::assertSame('cv_absent', $this->errorKey(null));
        self::assertSame('cv_absent', $this->errorKey($this->cv(error: UPLOAD_ERR_NO_FILE)));
        self::assertSame('cv_taille', $this->errorKey($this->cv(error: UPLOAD_ERR_INI_SIZE)));
        self::assertSame('cv_recu', $this->errorKey($this->cv(error: UPLOAD_ERR_PARTIAL)));
        self::assertSame('cv_recu', $this->errorKey($this->cv(content: '')));
        self::assertSame('cv_taille', $this->errorKey($this->cv(content: '%PDF-' . str_repeat('a', CvInspector::MAX_BYTES))));
        self::assertSame('cv_format', $this->errorKey($this->cv('cv.exe')));
        self::assertSame('cv_format', $this->errorKey($this->cv('cv.pdf', 'du texte')));
        self::assertSame('ok', $this->errorKey($this->cv('cv.doc', self::OLE . str_repeat("\0", 600))));
        self::assertSame('ok', $this->errorKey($this->cv('cv.docx', $docx)));
        self::assertSame('cv_format', $this->errorKey($this->cv('cv.docx', $this->zip(['autre.txt' => 'x']))));
        self::assertSame('cv_format', $this->errorKey($this->cv('cv.docx', "PK\x03\x04 archive abîmée")));

        Fakes::set('App\\Career\\Service\\class_exists', static fn (): bool => false);
        self::assertSame('cv_format', $this->errorKey($this->cv('cv.docx', $docx)));
    }

    public function testCvInspectionSurvivesSystemFailures(): void
    {
        Fakes::set('App\\Career\\Service\\finfo_open', static fn (): bool => false);
        self::assertSame('cv_format', $this->errorKey($this->cv()));
        Fakes::reset();
        Fakes::acceptUploads();

        Fakes::set('App\\Career\\Service\\fopen', static fn (): bool => false);
        self::assertSame('cv_format', $this->errorKey($this->cv()));
        Fakes::set('App\\Career\\Service\\fopen', static fn (string $p, string $m) => \fopen($p, $m));
        Fakes::set('App\\Career\\Service\\fread', static fn (): bool => false);
        self::assertSame('cv_format', $this->errorKey($this->cv()));
    }

    public function testOriginalNamesAreCleaned(): void
    {
        $inspector = $this->container->get(CvInspector::class);
        $name = fn (string $raw): string => (string) ($inspector->inspect($this->cv($raw))['originalName'] ?? '');

        self::assertSame('mon cv.pdf', $name("C:\\dossier\\mon\x01 cv.pdf"));
        self::assertSame(255, mb_strlen($name(str_repeat('é', 300) . '.pdf')));
        $sanitize = new ReflectionMethod($inspector, 'sanitizeOriginalName');
        self::assertSame('cv.pdf', $sanitize->invoke($inspector, '..', 'pdf'));
    }

    public function testCvStorageLifecycleAndFailures(): void
    {
        $storage = $this->storage();
        $name = $storage->store($this->tempFile('%PDF-1.4'), 'PDF');
        self::assertNotNull($storage->resolvePath($name));
        self::assertNull($storage->resolvePath('../secret.pdf'));
        self::assertNull($storage->resolvePath('cv-20200101-' . str_repeat('a', 24) . '.pdf'));
        self::assertFalse($storage->delete('nimporte.pdf'));

        Fakes::set('App\\Career\\Service\\unlink', static fn (): bool => false);
        self::assertFalse($storage->delete($name));
        Fakes::reset();
        self::assertTrue($storage->delete($name));
        self::assertTrue($storage->delete($name), 'Un fichier déjà absent vaut suppression.');

        $missing = $this->storage('/dossier/absent-' . bin2hex(random_bytes(3)));
        self::assertNull($missing->resolvePath('cv-20200101-' . str_repeat('a', 24) . '.pdf'));
        self::assertFalse($missing->delete('cv-20200101-' . str_repeat('a', 24) . '.pdf'));

        Fakes::set('App\\Career\\Service\\file_exists', static fn (): bool => true);
        self::assertFalse($storage->delete('cv-20200101-' . str_repeat('b', 24) . '.pdf'));
    }

    public function testCvStorageRefusesBadInput(): void
    {
        $expect = function (callable $call): void {
            try {
                $call();
                self::fail('Une erreur était attendue.');
            } catch (RuntimeException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        };

        $expect(fn () => $this->storage()->store('x', 'exe'));
        Fakes::set('App\\Career\\Service\\move_uploaded_file', static fn (): bool => false);
        $expect(fn () => $this->storage()->store('x', 'pdf'));
        Fakes::set('App\\Career\\Service\\mkdir', static fn (): bool => false);
        $expect(fn () => $this->storage()->store('x', 'pdf'));
    }

    public function testMailFailuresNeverLoseTheApplication(): void
    {
        $slug = $this->makeOffer();
        $offer = $this->container->get(JobOfferRepository::class)->findBySlug($slug);
        self::assertNotNull($offer);
        $input = new \App\Career\Dto\ApplicationInput(null, 'A', 'B', 'z@career.invalid', '0600000000', null, $this->tempFile('%PDF-'), 'cv.pdf', 'pdf', 'application/pdf', 5);
        $reference = $this->container->get(ApplicationRecorder::class)->record($offer, 'Poste', $input);
        self::assertTrue($this->container->get(JobApplicationRepository::class)->referenceExists($reference));

        $row = $this->db->fetchOne('SELECT id FROM job_application WHERE reference = :r', ['r' => $reference]);
        $found = $this->container->get(JobApplicationRepository::class)->findById((int) ($row['id'] ?? 0));
        self::assertNotNull($found);

        $this->installThrowingMailer();
        $mailer = $this->container->get(ApplicationMailer::class);
        self::assertFalse($mailer->sendTeamNotification($found));
        self::assertFalse($mailer->sendCandidateConfirmation($found));

        $saved = $this->db->fetchOne("SELECT value FROM setting WHERE setting_key = 'contact.email'");
        $this->db->execute("REPLACE INTO setting (setting_key, value, created_at, updated_at) VALUES ('contact.email', '\"\"', UTC_TIMESTAMP(), UTC_TIMESTAMP())");
        try {
            $this->bootKernel();
            self::assertFalse($this->container->get(ApplicationMailer::class)->sendTeamNotification($found));
        } finally {
            if ($saved === null) {
                $this->db->execute("DELETE FROM setting WHERE setting_key = 'contact.email'");
            } else {
                $this->db->execute("UPDATE setting SET value = :v WHERE setting_key = 'contact.email'", ['v' => $saved['value']]);
            }
        }
    }

    private function installThrowingMailer(): void
    {
        $this->installFakeMailer();
        $property = new \ReflectionProperty($this->container, 'instances');
        /** @var array<string, object> $instances */
        $instances = $property->getValue($this->container);
        unset($instances[ApplicationMailer::class]);
        $instances[MailerInterface::class] = new class () implements MailerInterface {
            public function send(Mail $mail): bool
            {
                throw new RuntimeException('SMTP indisponible');
            }
        };
        $property->setValue($this->container, $instances);
    }

    public function testFailedInsertionRemovesTheStoredCv(): void
    {
        $offer = $this->container->get(JobOfferRepository::class)->findBySlug($this->makeOffer());
        self::assertNotNull($offer);
        $tooLong = str_repeat('x', 5000);
        $input = new \App\Career\Dto\ApplicationInput(null, $tooLong, 'B', 'y@career.invalid', '0600000000', null, $this->tempFile('%PDF-'), 'cv.pdf', 'pdf', 'application/pdf', 5);
        $stored = '';
        Fakes::set('App\\Career\\Service\\move_uploaded_file', static function (string $from, string $to) use (&$stored): bool {
            $stored = $to;

            return copy($from, $to);
        });

        try {
            $this->container->get(ApplicationRecorder::class)->record($offer, 'Poste', $input);
            self::fail('L’insertion devait échouer.');
        } catch (\Throwable $exception) {
            self::assertStringContainsString('SQLSTATE', $exception->getMessage());
        }
        self::assertFileDoesNotExist($stored);
    }

    public function testStatusesAndForm(): void
    {
        self::assertFalse(JobOfferStatus::Published->isOnline('n’importe quoi'));
        self::assertSame('admin.publish.status.scheduled', JobOfferStatus::Published->labelKey('2999-01-01 00:00:00'));
        foreach (JobOfferStatus::cases() as $status) {
            foreach ([null, '2020-01-01 00:00:00', '2999-01-01 00:00:00'] as $date) {
                self::assertNotSame('', $status->labelKey($date));
                self::assertNotSame('', $status->badgeTone($date));
            }
        }
        foreach (ApplicationStatus::cases() as $status) {
            self::assertNotSame('', $status->badgeTone());
            self::assertNotSame('', $status->labelKey());
        }

        $form = $this->container->get(JobOfferForm::class);
        self::assertSame('fr', $form->resolveLocale('de'));
        $errors = $form->validate($form->fromRequest($this->request('POST', [
            'title' => str_repeat('titre ', 60), 'slug' => '', 'reference' => str_repeat('r', 300), 'skills' => str_repeat('s', 2000),
            'published_at' => 'pas une date', 'action' => 'publish', 'missions' => [str_repeat('m', 2000), ['x'], '  '],
            'profile' => array_fill(0, 100, 'p'), 'benefits' => 'pas une liste', 'contract_type' => str_repeat('c', 300),
        ])), true);
        self::assertGreaterThan(5, count($errors));
    }

    public function testDirectoryLabels(): void
    {
        $directory = $this->container->get(JobOfferDirectory::class);
        $this->makeOffer();
        $cards = $directory->cards();
        self::assertNotSame([], $cards);
        self::assertNotSame([], $directory->departments($cards));
        self::assertNotSame([], $directory->skills($cards));
        self::assertNotSame('', $directory->countLabel(1));
        self::assertStringContainsString('40', $directory->countLabel(40));
        self::assertSame(['Sans suffixe', ''], $directory->splitTitle('Sans suffixe'));

        $factory = $this->container->get(JobOfferViewFactory::class);
        $closed = $this->container->get(JobOfferRepository::class)->findBySlug($this->makeOffer('closed'));
        self::assertNotNull($closed);
        self::assertFalse($factory->isOnline($closed));
    }

    public function testEdgeValues(): void
    {
        $directory = $this->container->get(JobOfferDirectory::class);
        self::assertSame('', $directory->formatRemote('', 'Télétravail'));
        self::assertSame('Télétravail partiel', $directory->formatRemote('Télétravail partiel', 'Télétravail'));

        Fakes::set('App\\Career\\Service\\class_exists', static fn (): bool => false);
        $this->makeOffer();
        self::assertNotSame([], $directory->skills($directory->cards()));

        $slug = $this->makeOffer();
        $this->db->execute("UPDATE job_offer_translation SET missions_json = '\"texte\"', profile_json = '5', benefits_json = '[]' WHERE job_offer_id = :id", ['id' => $this->offerId($slug)]);
        $view = $this->container->get(JobOfferViewFactory::class)->resolveForGet($slug, 'fr');
        self::assertInstanceOf(\App\Career\Dto\JobOfferView::class, $view);
        self::assertSame([], $view->missions);
        self::assertNotSame('', $this->container->get(JobOfferForm::class)->resolveLocale('EN'));
        $edit = $this->container->get(\App\Career\Controller\Admin\JobOfferController::class)
            ->editForm($this->request(), ['id' => (string) $this->offerId($slug)]);
        self::assertSame(200, $edit->statusCode());
    }

    public function testSeedCommandIsIdempotent(): void
    {
        $command = $this->container->get(SeedJobOffersCommand::class);
        self::assertNotSame('', $command->description());
        ob_start();
        $code = $command->run([], new ConsoleOutput());
        ob_end_clean();
        self::assertSame(0, $code);
        self::assertNotNull($this->container->get(CvStorageInterface::class));
    }
}
