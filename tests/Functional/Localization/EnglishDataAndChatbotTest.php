<?php

declare(strict_types=1);

namespace App\Tests\Functional\Localization;

use App\Career\Command\ImportJobOffersCommand;
use App\Career\Dto\JobOfferView;
use App\Career\Service\JobOfferViewFactory;
use App\Catalog\Repository\ServiceRepository;
use App\Chatbot\Service\AnswerGuard;
use App\Chatbot\Service\PromptBuilder;
use App\Chatbot\Service\ReplyBuilder;
use App\Core\Console\ConsoleOutput;
use App\Localization\Command\ImportEnglishDataCommand;
use App\Portfolio\Repository\ProjectRepository;
use App\Portfolio\Repository\ProjectTranslationRepository;
use App\Tests\Functional\AdminFunctionalTestCase;

final class EnglishDataAndChatbotTest extends AdminFunctionalTestCase
{
    protected function setUp(): void
    {
        $this->setUpAdmin();
    }

    protected function tearDown(): void
    {
        $this->tearDownAdmin();
    }

    public function testImportEnglishDataIsIdempotentAndPreservesEdits(): void
    {
        $command = $this->container->get(ImportEnglishDataCommand::class);
        self::assertSame('app:import:english-data', $command->name());
        self::assertSame(0, $command->run([], new ConsoleOutput()));

        $services = $this->container->get(ServiceRepository::class);
        $web = $services->findByCode('web');
        self::assertNotNull($web);
        $essential = $services->findPlansByServiceId($web->id)[0];
        $enPlan = $services->findPlanTranslation($essential->id, 'en');
        self::assertNotNull($enPlan);
        self::assertSame('Essential', $enPlan->name);

        // Modifie la traduction EN d'une formule et vérifie qu'un second import ne l'écrase pas.
        $services->upsertPlanTranslation($essential->id, 'en', 'Custom Essential', $enPlan->tagline, $enPlan->delay, $enPlan->features);
        $projects = $this->container->get(ProjectRepository::class);
        $projectTr = $this->container->get(ProjectTranslationRepository::class);
        $restopilot = $projects->findBySlug('developpement-d-une-application-web-de-gestion-pour-restaurants');
        self::assertNotNull($restopilot);
        $enProject = $projectTr->findTranslation($restopilot->id, 'en');
        self::assertNotNull($enProject);

        self::assertSame(0, $command->run([], new ConsoleOutput()));
        self::assertSame('Custom Essential', $services->findPlanTranslation($essential->id, 'en')?->name);
        self::assertSame('Restopilot', $projectTr->findTranslation($restopilot->id, 'en')?->name);

        // Restaure le nom d'origine pour laisser la base de test propre.
        $services->upsertPlanTranslation($essential->id, 'en', 'Essential', $enPlan->tagline, $enPlan->delay, $enPlan->features);
    }

    public function testChatbotEnglishPriceSheetGuardAndPrompt(): void
    {
        $this->container->get(ImportEnglishDataCommand::class)->run([], new ConsoleOutput());

        $sheet = $this->container->get(ReplyBuilder::class)->priceSheet('en');
        self::assertStringContainsString('excl. VAT', $sheet);
        self::assertStringContainsString('per month', $sheet);
        self::assertStringNotContainsString(' HT', $sheet);
        self::assertStringNotContainsString('par mois', $sheet);
        self::assertStringContainsString('€1,490', $sheet);

        $guard = new AnswerGuard();
        self::assertTrue($guard->accepts('The Professional website plan is €1,490 excl. VAT.', $sheet, $sheet));
        self::assertTrue($guard->accepts('Website Essential (€790 excl. VAT) and Chatbot (€990 excl. VAT) come to €1,780 excl. VAT.', $sheet, $sheet));
        self::assertFalse($guard->accepts('Our price is €9,999 excl. VAT.', $sheet, $sheet));

        $messages = $this->container->get(PromptBuilder::class)->build('en', $sheet, [], [], 'How much is a website?');
        self::assertStringContainsString('Always reply in English (British English).', $messages[0]['content']);
        self::assertStringContainsString('€790 excl. VAT', $messages[0]['content']);
        self::assertStringNotContainsString('FICHE DES PRIX', $messages[0]['content']);
    }

    public function testJobOfferEnglishHoursHaveNoDuplicate(): void
    {
        $this->container->get(ImportJobOffersCommand::class)->run([], new ConsoleOutput());
        $view = $this->container->get(JobOfferViewFactory::class)->resolveForGet('developpeur-full-stack-java-angular', 'en');
        self::assertInstanceOf(JobOfferView::class, $view);
        self::assertStringContainsString("35\u{00A0}h / week", $view->contractHoursLine);
        self::assertStringNotContainsString('per week', $view->contractHoursLine);
        self::assertStringNotContainsString('par semaine', $view->contractHoursLine);
    }

    public function testOfferSkillsEditablePerLocaleAndProtectedFromOverwrite(): void
    {
        $this->container->get(ImportJobOffersCommand::class)->run([], new ConsoleOutput());
        $offers = $this->container->get(\App\Career\Repository\JobOfferRepository::class);
        $tr = $this->container->get(\App\Career\Repository\JobOfferTranslationRepository::class);
        $offer = $offers->findBySlug('commercial-b2b-solutions-digitales');
        self::assertNotNull($offer);

        $this->container->get(\App\Career\Service\JobOfferManager::class)->update(
            $offer,
            new \App\Career\Dto\JobOfferInput(
                locale: 'en', action: 'save', version: $offer->version,
                title: 'Edited B2B Title', department: 'Sales & Growth', contractType: 'Permanent (Full-time)',
                location: 'Paris (75008), France', remotePolicy: 'Remote work available', workHours: "35\u{00A0}h / week",
                salary: 'Based on experience', experience: '2 to 5 years', summary: 'Summary',
                seoTitle: '', descriptionHtml: '<p>Desc</p>', missions: ['M'], profile: ['P'], benefits: ['B'],
                slug: $offer->slug, reference: $offer->reference, skills: 'Custom EN Skill, CRM',
                isFeatured: $offer->isFeatured, status: $offer->status,
                publishedAtInput: '', publishedAtUtc: $offer->publishedAt, isIndexable: $offer->isIndexable,
            ),
        );

        self::assertSame('Custom EN Skill, CRM', $tr->findTranslation($offer->id, 'en')?->skills);
        self::assertStringContainsString('Vente conseil B2B', $tr->findTranslation($offer->id, 'fr')?->skills ?? '');

        $this->container->get(ImportEnglishDataCommand::class)->run([], new ConsoleOutput());
        self::assertSame('Custom EN Skill, CRM', $tr->findTranslation($offer->id, 'en')?->skills);

        $this->container->get(ImportJobOffersCommand::class)->run([], new ConsoleOutput());
        self::assertSame('Custom EN Skill, CRM', $tr->findTranslation($offer->id, 'en')?->skills);

        // Restaure l'offre d'origine pour ne pas polluer les autres tests.
        $this->db->execute("DELETE FROM job_offer WHERE slug = 'commercial-b2b-solutions-digitales'");
        $this->container->get(ImportJobOffersCommand::class)->run([], new ConsoleOutput());
    }
}
