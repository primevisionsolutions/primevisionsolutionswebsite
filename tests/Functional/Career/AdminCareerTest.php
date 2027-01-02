<?php

declare(strict_types=1);

namespace App\Tests\Functional\Career;

use App\Career\Contract\CvStorageInterface;
use App\Career\Controller\Admin\JobApplicationController;
use App\Career\Controller\Admin\JobOfferController;
use App\Career\Dto\ApplicationInput;
use App\Career\Repository\JobOfferRepository;
use App\Career\Service\ApplicationRecorder;
use App\Core\Http\HttpException;
use App\Core\Http\Response;
use App\Tests\Support\Fakes;

final class AdminCareerTest extends CareerTestCase
{
    private function applications(): JobApplicationController
    {
        return $this->container->get(JobApplicationController::class);
    }

    private function offers(): JobOfferController
    {
        return $this->container->get(JobOfferController::class);
    }

    private function statusOf(callable $call): int
    {
        try {
            $response = $call();
            self::assertInstanceOf(Response::class, $response);

            return $response->statusCode();
        } catch (HttpException $exception) {
            return $exception->statusCode();
        }
    }

    private function application(): int
    {
        $offer = $this->container->get(JobOfferRepository::class)->findBySlug($this->makeOffer());
        self::assertNotNull($offer);
        $input = new ApplicationInput('m', 'Alex', 'Essai', 'a_' . bin2hex(random_bytes(3)) . '@career.invalid', '0600000000', 'Bonjour', $this->tempFile('%PDF-'), 'Mon CV.pdf', 'pdf', 'application/pdf', 5);
        $reference = $this->container->get(ApplicationRecorder::class)->record($offer, 'Poste', $input);
        $row = $this->db->fetchOne('SELECT id FROM job_application WHERE reference = :r', ['r' => $reference]);

        return (int) ($row['id'] ?? 0);
    }

    public function testListingDetailAndExport(): void
    {
        $id = $this->application();
        $list = $this->applications()->index($this->request(query: ['status' => 'new', 'q' => 'Essai', 'page' => '99']));
        self::assertSame(200, $list->statusCode());
        self::assertSame(200, $this->applications()->show($this->request(query: ['supprimer' => '1']), ['id' => (string) $id])->statusCode());
        self::assertSame(404, $this->statusOf(fn () => $this->applications()->show($this->request(), ['id' => '0'])));
        self::assertStringContainsString('Essai', $this->applications()->export($this->request(query: ['status' => 'new']))->content());

        $cv = $this->applications()->downloadCv($this->request(), ['id' => (string) $id]);
        self::assertSame(200, $cv->statusCode());
        $this->db->execute("UPDATE job_application SET cv_stored_name = 'cv-20200101-000000000000000000000000.pdf' WHERE id = :id", ['id' => $id]);
        self::assertSame(404, $this->statusOf(fn () => $this->applications()->downloadCv($this->request(), ['id' => (string) $id])));
    }

    public function testFollowUpActions(): void
    {
        $id = $this->application();
        $params = ['id' => (string) $id];
        $update = fn (array $post): int => $this->statusOf(fn () => $this->applications()->update($this->request('POST', $post), $params));

        self::assertSame(400, $update(['action' => 'autre']));
        self::assertSame(400, $update(['action' => 'status', 'internal_notes' => ['x']]));
        self::assertSame(302, $update(['action' => 'status', 'status' => 'inconnu']));
        self::assertSame(302, $update(['action' => 'status', 'status' => 'interview']));
        self::assertSame(302, $update(['action' => 'status', 'status' => 'accepted', 'internal_notes' => 'Très bien']));
        self::assertSame(400, $update(['action' => 'notes']));
        self::assertSame(302, $update(['action' => 'notes', 'internal_notes' => 'À rappeler']));
        self::assertSame('À rappeler', $this->db->fetchOne('SELECT internal_notes FROM job_application WHERE id = :id', ['id' => $id])['internal_notes'] ?? null);

        $this->actAs($this->editor);
        self::assertSame(403, $update(['action' => 'delete']));
        $this->actAs($this->admin);
        Fakes::set('App\\Career\\Service\\unlink', static fn (): bool => false);
        self::assertSame(302, $update(['action' => 'delete']));
        self::assertNotNull($this->db->fetchOne('SELECT id FROM job_application WHERE id = :id', ['id' => $id]));
        Fakes::reset();
        self::assertSame(302, $update(['action' => 'delete']));
        self::assertNull($this->db->fetchOne('SELECT id FROM job_application WHERE id = :id', ['id' => $id]));
        self::assertNotNull($this->container->get(CvStorageInterface::class));
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function offerPost(array $overrides = []): array
    {
        return $overrides + [
            'action' => 'save', 'title' => 'Testeur logiciel', 'slug' => 't-crud-' . bin2hex(random_bytes(4)),
            'department' => 'Qualité', 'contract_type' => 'CDI', 'location' => 'Paris', 'summary' => str_repeat('Résumé. ', 10),
            'description_html' => '<p>Texte.</p>', 'missions' => ['Tester'], 'profile' => ['Rigueur'], 'benefits' => ['Café'], 'is_indexable' => '1',
        ];
    }

    private function createdId(Response $response): string
    {
        self::assertSame(302, $response->statusCode(), $response->content() === '' ? '' : strip_tags(substr($response->content(), -1500)));
        self::assertSame(1, preg_match('#/admin/offres/(\d+)#', $response->headers()['Location'], $m));

        return $m[1];
    }

    public function testListFiltersAndNewForm(): void
    {
        $this->makeOffer();
        $this->makeOffer('draft', translated: false);
        foreach (['published', 'scheduled', 'draft', 'closed', 'autre'] as $status) {
            $page = $this->offers()->index($this->request(query: ['status' => $status, 'q' => '100%_', 'saved' => 'deleted']));
            self::assertSame(200, $page->statusCode());
        }
        self::assertSame(200, $this->offers()->index($this->request())->statusCode());
        self::assertSame(200, $this->offers()->createForm($this->request())->statusCode());
        self::assertSame(404, $this->statusOf(fn () => $this->offers()->editForm($this->request(), ['id' => 'abc'])));
    }

    public function testOfferLifecycle(): void
    {
        $post = $this->offerPost(['action' => 'publish', 'published_at' => '2999-01-01T10:00']);
        $id = $this->createdId($this->offers()->store($this->request('POST', $post)));
        $edit = fn (array $query = []): string => $this->offers()->editForm($this->request(query: $query), ['id' => $id])->content();
        $version = fn (): string => (string) ($this->db->fetchOne('SELECT version FROM job_offer WHERE id = :id', ['id' => $id])['version'] ?? '');
        $update = fn (array $changes): Response => $this->offers()->update($this->request('POST', $changes + ['locale' => 'fr', 'version' => $version()] + $post), ['id' => $id]);

        foreach (['online', 'scheduled', 'offline', 'closed', 'saved', 'x'] as $toast) {
            self::assertStringContainsString('job-offer-editor-form', $edit(['saved' => $toast, 'supprimer' => '1']));
        }
        self::assertStringContainsString('scheduled', $update(['action' => 'publish'])->headers()['Location']);
        self::assertStringContainsString('saved=online', $update(['action' => 'publish', 'published_at' => '2020-01-01T10:00'])->headers()['Location']);
        self::assertStringContainsString('saved=saved', $update(['action' => 'publish', 'published_at' => ''])->headers()['Location']);
        self::assertStringContainsString('saved=saved', $update(['action' => 'save', 'slug' => 't-renomme-' . $id, 'published_at' => ''])->headers()['Location']);
        self::assertStringContainsString('saved=offline', $update(['action' => 'unpublish', 'published_at' => ''])->headers()['Location']);
        self::assertStringContainsString('saved=saved', $update(['action' => 'unpublish', 'published_at' => ''])->headers()['Location']);
        self::assertStringContainsString('saved=closed', $update(['action' => 'close', 'published_at' => ''])->headers()['Location']);

        // Traduction : les champs communs restent ceux du français.
        self::assertStringContainsString('lang=en', $update(['locale' => 'en', 'title' => 'Software tester', 'description_html' => null])->headers()['Location']);
        self::assertStringContainsString('Software tester', $edit(['lang' => 'en']));
        self::assertNotSame('', $edit(['lang' => 'it']));

        self::assertSame(422, $update(['title' => ''])->statusCode());
        self::assertSame(422, $update(['title' => '', 'description_html' => null])->statusCode());
        self::assertSame(422, $this->offers()->store($this->request('POST', $this->offerPost(['title' => '!!!', 'slug' => ''])))->statusCode());
        self::assertSame(422, $update(['title' => 'Poste [prix:jeton-inconnu]'])->statusCode());
        self::assertSame(409, $update(['version' => '1'])->statusCode());
        self::assertSame(409, $update(['locale' => 'en', 'version' => '1'])->statusCode());
        self::assertSame(422, $this->offers()->store($this->request('POST', $this->offerPost(['title' => 'Poste [prix:jeton-inconnu]'])))->statusCode());

        $this->actAs($this->editor);
        self::assertSame(403, $this->statusOf(fn () => $update(['action' => 'delete'])));
        $this->actAs($this->admin);
        self::assertSame('/admin/offres?saved=deleted', $update(['action' => 'delete'])->headers()['Location']);
    }

    public function testToastsAtCreationAndGoogleAdvice(): void
    {
        $this->createdId($this->offers()->store($this->request('POST', $this->offerPost(['action' => 'close']))));
        $online = $this->offers()->store($this->request('POST', $this->offerPost(['action' => 'publish'])));
        self::assertStringContainsString('saved=online', $online->headers()['Location']);

        foreach ([
            ['is_indexable' => ''],
            ['seo_title' => str_repeat('a', 70)],
            ['summary' => str_repeat('a', 200)],
            ['summary' => 'court'],
            [],
        ] as $case) {
            $page = $this->offers()->store($this->request('POST', $this->offerPost($case + ['title' => 'Poste', 'slug' => '', 'reference' => str_repeat('r', 400)])));
            self::assertSame(422, $page->statusCode());
        }

        // Titre vide dans une langue : l'écran reprend le titre français, puis le slug.
        $id = (string) $this->offerId($this->makeOffer());
        self::assertStringContainsString('Développeur', $this->offers()->editForm($this->request(query: ['lang' => 'it']), ['id' => $id])->content());
        $bare = (string) $this->offerId($this->makeOffer(translated: false));
        self::assertStringContainsString('t-offre-', $this->offers()->editForm($this->request(query: ['lang' => 'en']), ['id' => $bare])->content());
    }
}
