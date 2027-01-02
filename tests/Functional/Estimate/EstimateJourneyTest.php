<?php

declare(strict_types=1);

namespace App\Tests\Functional\Estimate;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Estimate\Controller\Site\EstimateLeadController;
use App\Estimate\Controller\Site\EstimatePdfController;
use App\Estimate\Controller\Site\WorkshopLeadController;
use App\Estimate\Dto\EstimateInput;
use App\Estimate\Form\EstimateLeadForm;
use App\Estimate\Service\DemoTrades;
use App\Estimate\Service\EstimateCalculator;
use App\Estimate\Service\EstimatePageData;
use App\Estimate\Service\MobileLeadSource;
use App\Shared\Security\HumanVerifierInterface;
use App\Tests\Functional\FunctionalTestCase;
use ReflectionMethod;
use RuntimeException;

/**
 * Suit un visiteur du simulateur et des ateliers : demande, PDF, refus et cas limites.
 */
final class EstimateJourneyTest extends FunctionalTestCase
{
    private string $email = '';

    protected function setUp(): void
    {
        $this->bootKernel();
        $this->email = 'essai-' . bin2hex(random_bytes(4)) . '@example.invalid';
        $this->clearRateLimits();
    }

    protected function tearDown(): void
    {
        $this->db->execute('DELETE FROM `lead` WHERE email = :e', ['e' => $this->email]);
        $this->clearRateLimits();
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, string> $headers
     */
    private function submission(array $post, array $headers = []): Request
    {
        return new Request('POST', '/simulateur-lead', [], $post, [], ['host' => 'localhost'] + $headers, [], '', '127.0.0.1', false);
    }

    /** @return array<string, mixed> */
    private function estimate(): array
    {
        return [
            'service' => 'shop',
            'palier' => '1',
            'elements' => '200',
            'options' => ['payment', 'seo', 'multilang', 'ai_assistant'],
            'forfait' => 'premium',
            'nom' => 'Camille Essai',
            'email' => $this->email,
            'note' => 'Une remarque.',
            'consentement' => '1',
        ];
    }

    private function refuseHumans(): void
    {
        $this->clearRateLimits();
        $this->bootKernel();
        $this->container->factory(HumanVerifierInterface::class, static fn () => new class () implements HumanVerifierInterface {
            public function verify(Request $request): bool
            {
                return false;
            }
        });
    }

    public function testEstimateRequest(): void
    {
        $controller = $this->container->get(EstimateLeadController::class);
        $submit = fn (array $post, array $headers = []): int => $this->container->get(EstimateLeadController::class)
            ->submit($this->submission($post, $headers))->statusCode();

        self::assertSame(303, $submit($this->estimate()));
        self::assertNotNull($this->db->fetchOne('SELECT id FROM `lead` WHERE email = :e', ['e' => $this->email]));
        self::assertSame(303, $submit([]));
        self::assertSame(303, $controller->submit($this->submission([], ['content-length' => '9999999']))->statusCode());

        $this->refuseHumans();
        self::assertSame(422, $submit($this->estimate(), ['accept' => 'application/json']));
        self::assertSame(303, $submit($this->estimate()));
    }

    public function testWorkshopRequest(): void
    {
        $submit = fn (array $post, array $headers = []): int => $this->container->get(WorkshopLeadController::class)
            ->submit($this->submission($post, $headers))->statusCode();
        $json = ['accept' => 'application/json'];
        $demo = ['source' => 'demo_ia', 'metier' => 'batiment', 'nom' => 'Camille', 'email' => $this->email, 'note' => 'Une remarque.', 'consentement' => '1'];

        self::assertSame(303, $submit(['source' => 'inconnue']));
        self::assertSame(422, $submit(['source' => 'inconnue'], $json));
        self::assertSame(413, $submit($demo, $json + ['content-length' => '9999999']));
        self::assertSame(303, $submit($demo));

        $this->refuseHumans();
        self::assertSame(422, $submit($demo, $json));
    }

    public function testPdfFailureIsReported(): void
    {
        // Les textes nécessaires au document ne se lisent plus : le visiteur reçoit une erreur claire.
        $broken = $this->createStub(ContentReaderInterface::class);
        $broken->method('section')->willThrowException(new RuntimeException('panne'));
        $broken->method('items')->willThrowException(new RuntimeException('panne'));
        $this->container->factory(ContentReaderInterface::class, static fn () => $broken);
        $response = $this->container->get(EstimatePdfController::class)->download($this->submission($this->estimate(), ['accept' => 'application/json']));

        self::assertSame(500, $response->statusCode());
    }

    public function testDocumentsAndHints(): void
    {
        $calculator = $this->container->get(EstimateCalculator::class);
        $result = $calculator->calculate(EstimateLeadForm::readEstimateInput($this->submission($this->estimate())) ?? new EstimateInput('shop', 1, 200));
        $pdf = $this->container->get(EstimatePdfController::class);
        foreach ([$this->estimate(), ['service' => 'ai'] + $this->estimate()] as $post) {
            self::assertStringStartsWith('%PDF', $pdf->download($this->submission($post))->content());
        }

        $data = $this->container->get(EstimatePageData::class);
        $page = $data->build('fr', 'shop');
        self::assertNotEmpty($page);
        $data->build('fr', 'inconnu');
        self::assertNotSame('', $data->formatElementsHint($result, ['hasElements' => true, 'feminine' => false, 'includedElements' => 2], 'fr'));
        self::assertSame('', $data->formatElementsHint($result, ['hasElements' => false], 'fr'));

        $calculator->calculate(new EstimateInput('inconnu', 0, 1));
        $calculator->formatDelay(2, 2, 'fr');
        $calculator->formatDelay(1, 1, 'fr');
        $plan = new ReflectionMethod(EstimateCalculator::class, 'resolvePlan');
        self::assertSame('none', $plan->invoke($calculator, 'inconnu', 'fr')['code']);

        $mobile = $this->container->get(MobileLeadSource::class);
        self::assertSame('/simulateur-mobile#devis', $mobile->returnUrl());
        self::assertNull($mobile->read($this->submission([])));

        self::assertNotEmpty($this->container->get(DemoTrades::class));
        $steps = new ReflectionMethod(DemoTrades::class, 'readSteps');
        self::assertSame([], $steps->invoke($this->container->get(DemoTrades::class), 'erreurs.liens.liste', 'fr'));
    }
}
