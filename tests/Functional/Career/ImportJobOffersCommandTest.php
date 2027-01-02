<?php

declare(strict_types=1);

namespace App\Tests\Functional\Career;

use App\Career\Command\ImportJobOffersCommand;
use App\Career\Command\SeedJobOffersCommand;
use App\Career\Controller\Site\JobOfferController;
use App\Career\Controller\Site\JobOfferListController;
use App\Career\Dto\JobOfferView;
use App\Career\Enum\JobOfferStatus;
use App\Career\Repository\JobOfferRepository;
use App\Career\Repository\JobOfferTranslationRepository;
use App\Career\Service\JobOfferViewFactory;
use App\Core\Console\ConsoleOutput;

final class ImportJobOffersCommandTest extends CareerTestCase
{
    /** @var list<string> */
    private const array PROD_SLUGS = [
        'developpeur-full-stack-java-angular',
        'developpeur-senior-php-symfony',
        'chef-de-projet-digital',
        'commercial-b2b-solutions-digitales',
        'teleconseiller-relation-client',
        'designer-ui-ux-product',
        'data-engineer-ia-automatisation',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->deleteProdOffers();
    }

    protected function tearDown(): void
    {
        $this->deleteProdOffers();
        parent::tearDown();
    }

    private function deleteProdOffers(): void
    {
        $placeholders = implode(', ', array_fill(0, count(self::PROD_SLUGS), '?'));
        $this->db->execute("DELETE FROM job_offer WHERE slug IN ($placeholders)", self::PROD_SLUGS);
    }

    private function runImport(): void
    {
        $command = $this->container->get(ImportJobOffersCommand::class);
        self::assertSame('app:import:job-offers', $command->name());
        self::assertNotSame('', $command->description());
        self::assertSame(0, $command->run([], new ConsoleOutput()));
    }

    public function testImportCreatesThenIsIdempotent(): void
    {
        $this->runImport();

        $offers = $this->container->get(JobOfferRepository::class);
        $tr = $this->container->get(JobOfferTranslationRepository::class);

        $before = [];
        foreach (self::PROD_SLUGS as $slug) {
            $offer = $offers->findBySlug($slug);
            self::assertNotNull($offer);
            self::assertSame(JobOfferStatus::Published, $offer->status);
            self::assertTrue($offer->everPublished);
            self::assertTrue($offer->isIndexable);
            self::assertSame(1, $offer->version);
            $before[$slug] = $offer->updatedAt;
        }

        // Vérifie la conversion Europe/Paris 12:00 -> UTC (heure d'été / heure d'hiver).
        self::assertSame('2026-10-20 10:00:00', $offers->findBySlug('developpeur-full-stack-java-angular')?->publishedAt);
        self::assertSame('2026-10-25 11:00:00', $offers->findBySlug('commercial-b2b-solutions-digitales')?->publishedAt);
        self::assertSame('2026-10-29 11:00:00', $offers->findBySlug('data-engineer-ia-automatisation')?->publishedAt);

        // Second lancement : aucune modification.
        $this->runImport();
        foreach (self::PROD_SLUGS as $slug) {
            $offer = $offers->findBySlug($slug);
            self::assertNotNull($offer);
            self::assertSame(1, $offer->version);
            self::assertSame($before[$slug], $offer->updatedAt);
        }

        $commercial = $offers->findBySlug('commercial-b2b-solutions-digitales');
        self::assertNotNull($commercial);
        self::assertStringContainsString('commissions déplafonnées', implode(' ', $tr->findTranslation($commercial->id, 'fr')?->benefits ?? []));
        self::assertStringContainsString('uncapped commissions', implode(' ', $tr->findTranslation($commercial->id, 'en')?->benefits ?? []));
        self::assertStringContainsString('provvigioni senza tetto massimo', implode(' ', $tr->findTranslation($commercial->id, 'it')?->benefits ?? []));
    }

    public function testImportUpdatesSeededOffersAndSkipsDashboardEdits(): void
    {
        $seed = $this->container->get(SeedJobOffersCommand::class);
        self::assertSame(0, $seed->run([], new ConsoleOutput()));

        $offers = $this->container->get(JobOfferRepository::class);
        $tr = $this->container->get(JobOfferTranslationRepository::class);

        $edited = $offers->findBySlug('chef-de-projet-digital');
        self::assertNotNull($edited);
        self::assertTrue($offers->bumpVersion($edited->id, $edited->version));
        $this->db->execute("UPDATE job_offer_translation SET title = 'Titre modifié dashboard' WHERE job_offer_id = :id AND locale = 'fr'", ['id' => $edited->id]);

        $this->runImport();

        self::assertSame('Titre modifié dashboard', $tr->findTranslation($edited->id, 'fr')?->title);
        self::assertSame(2, $offers->findBySlug('chef-de-projet-digital')?->version);

        $updated = $offers->findBySlug('developpeur-full-stack-java-angular');
        self::assertNotNull($updated);
        self::assertSame(JobOfferStatus::Published, $updated->status);
        self::assertSame('PVS-TECH-01', $updated->reference);
        self::assertSame(2, $updated->version);
        self::assertSame('Paris (75008)', $tr->findTranslation($updated->id, 'fr')?->location);
        self::assertSame('Full Stack Java / Angular Developer (M/F)', $tr->findTranslation($updated->id, 'en')?->title);
        self::assertSame('Sviluppatore Full Stack Java / Angular (M/F)', $tr->findTranslation($updated->id, 'it')?->title);
    }

    public function testPublicPagesRenderAllOffersWithLocationHoursAndForm(): void
    {
        $this->runImport();

        $listResponse = $this->container->get(JobOfferListController::class)->index($this->request());
        self::assertSame(200, $listResponse->statusCode());
        $listHtml = $listResponse->content();
        self::assertStringContainsString('7 postes', $listHtml);
        self::assertStringContainsString('careers-department', $listHtml);
        self::assertStringContainsString('careers-skill', $listHtml);

        $controller = $this->container->get(JobOfferController::class);
        foreach (self::PROD_SLUGS as $slug) {
            self::assertStringContainsString('/carrieres/' . $slug, $listHtml);
            $response = $controller->show($this->request(), ['slug' => $slug]);
            self::assertSame(200, $response->statusCode());
            $html = $response->content();
            self::assertStringContainsString('Paris (75008)', $html);
            self::assertStringContainsString("35\u{00A0}h", $html);
            self::assertStringNotContainsString('semaine par semaine', $html);
            self::assertStringContainsString('id="postuler"', $html);
            self::assertStringContainsString('"@type":"JobPosting"', $html);
            self::assertStringContainsString('75008', $html);
            self::assertStringContainsString('"addressLocality":"Paris"', $html);
        }

        $this->assertLocalizedOfferRenders('en', 'Full Stack Java / Angular Developer');
        $this->assertLocalizedOfferRenders('it', 'Sviluppatore Full Stack Java / Angular');
    }

    private function assertLocalizedOfferRenders(string $locale, string $expectedTitle): void
    {
        $view = $this->container->get(JobOfferViewFactory::class)->resolveForGet('developpeur-full-stack-java-angular', $locale);
        self::assertInstanceOf(JobOfferView::class, $view);
        self::assertSame($expectedTitle, $view->titlePlain);
        self::assertStringContainsString("35\u{00A0}h", $view->contractHoursLine);
        self::assertStringNotContainsString('semaine par semaine', $view->contractHoursLine);
    }
}
