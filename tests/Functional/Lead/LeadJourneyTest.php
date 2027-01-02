<?php

declare(strict_types=1);

namespace App\Tests\Functional\Lead;

use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Mail\MailerInterface;
use App\Lead\Contract\LeadRecorderInterface;
use App\Lead\Controller\Admin\LeadController;
use App\Lead\Controller\Site\ContactController;
use App\Lead\Controller\Site\PageLeadController;
use App\Lead\Enum\LeadStatus;
use App\Lead\Form\PageLeadForm;
use App\Lead\Repository\LeadRepository;
use App\Lead\Repository\LeadStatsRepository;
use App\Lead\Service\ContactPrefill;
use App\Lead\Service\LeadMailer;
use App\Settings\Enum\SettingKey;
use App\Settings\Service\Settings;
use App\Shared\Security\HumanVerifierInterface;
use App\Tests\Functional\AdminFunctionalTestCase;
use RuntimeException;

/**
 * Suit une demande depuis le formulaire public jusqu'à son traitement dans le tableau de bord.
 */
final class LeadJourneyTest extends AdminFunctionalTestCase
{
    private string $email = '';

    protected function setUp(): void
    {
        $this->setUpAdmin();
        $this->email = 'essai-' . bin2hex(random_bytes(4)) . '@example.invalid';
        $this->clearRateLimits();
    }

    protected function tearDown(): void
    {
        $this->db->execute('DELETE FROM `lead` WHERE email = :e', ['e' => $this->email]);
        $this->clearRateLimits();
        $this->tearDownAdmin();
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, string> $headers
     */
    private function publicPost(string $path, array $post, array $headers = []): Request
    {
        return new Request('POST', $path, [], $post, [], ['host' => 'localhost'] + $headers, [], '', '127.0.0.1', false);
    }

    /** @return array<string, string> */
    private function contactFields(): array
    {
        return [
            'nom' => 'Camille Essai',
            'email' => $this->email,
            'telephone' => '0600000000',
            'entreprise' => 'Essai SARL',
            'service' => 'web',
            'budget' => 'x',
            'delai' => 'x',
            'offre' => 'Formule',
            'site' => 'https://example.invalid',
            'message' => "Bonjour,\r\nvoici un message assez long pour être accepté.",
            'consentement' => '1',
            'consent' => '1',
        ];
    }

    private function refuseHumans(): void
    {
        $this->container->factory(HumanVerifierInterface::class, static fn () => new class () implements HumanVerifierInterface {
            public function verify(Request $request): bool
            {
                return false;
            }
        });
    }

    public function testContactForm(): void
    {
        $controller = $this->container->get(ContactController::class);
        $sent = $controller->submit($this->publicPost('/contact', $this->contactFields()));
        self::assertSame(303, $sent->statusCode());
        self::assertNotNull($this->db->fetchOne('SELECT id FROM `lead` WHERE email = :e', ['e' => $this->email]));

        $thanks = new Request('GET', '/contact', ['envoye' => '1'], [], [], ['host' => 'localhost'], [], '', '127.0.0.1', false);
        $this->assertHtmlOk($controller->show($thanks));
        $this->assertHtmlOk($controller->show($this->makeRequest('GET', '/contact', ['service' => 'web'])));
        self::assertSame(422, $controller->submit($this->publicPost('/contact', []))->statusCode());
        self::assertSame('web', $this->container->get(ContactPrefill::class)->fromRequest($this->makeRequest('GET', '/contact', ['service' => 'web']))['service']);

        $this->clearRateLimits();
        $this->bootKernel();
        $this->refuseHumans();
        self::assertSame(422, $this->container->get(ContactController::class)->submit($this->publicPost('/contact', []))->statusCode());

        $this->clearRateLimits();
        $this->bootKernel();
        $recorder = $this->createStub(LeadRecorderInterface::class);
        $recorder->method('record')->willThrowException(new RuntimeException('panne'));
        $this->bootKernel();
        $this->container->factory(LeadRecorderInterface::class, static fn () => $recorder);
        self::assertSame(500, $this->container->get(ContactController::class)->submit($this->publicPost('/contact', $this->contactFields()))->statusCode());
    }

    public function testShortFormWithoutJavascript(): void
    {
        $controller = $this->container->get(PageLeadController::class);
        $fields = ['nom' => 'Camille Essai', 'email' => $this->email, 'projet' => 'Un site vitrine pour mon activité.', 'consent' => '1', 'consentement' => '1'];
        $submit = fn (array $post): string => (string) $this->container->get(PageLeadController::class)
            ->submit($this->publicPost('/demande', $post))->headers()['Location'];

        self::assertSame('/creation-site-web#demande', $submit($fields + ['_return' => '/creation-site-web#haut']));
        self::assertSame('/#demande', $submit(['_return' => 'https://ailleurs.invalid'] + $fields));
        self::assertSame(303, $controller->submit($this->publicPost('/demande', ['nom' => ['x']]))->statusCode());

        $this->clearRateLimits();
        $this->bootKernel();
        $this->refuseHumans();
        self::assertSame(422, $this->container->get(PageLeadController::class)->submit($this->publicPost('/demande', $fields, ['accept' => 'application/json']))->statusCode());
        self::assertSame(303, $this->container->get(PageLeadController::class)->submit($this->publicPost('/demande', $fields))->statusCode());

        // Un champ qui n'est pas un texte est lu comme vide.
        $this->container->get(PageLeadForm::class)->handle($this->publicPost('/demande', ['nom' => ['x'], 'projet' => ['x'], 'email' => ['x']]));
    }

    public function testFollowUpInTheDashboard(): void
    {
        $this->container->get(ContactController::class)->submit($this->publicPost('/contact', $this->contactFields()));
        $id = (int) $this->db->fetchOne('SELECT id FROM `lead` WHERE email = :e', ['e' => $this->email])['id'];
        $repository = $this->container->get(LeadRepository::class);
        $lead = $repository->findById($id);
        self::assertNotNull($lead);
        self::assertTrue($repository->referenceExists($lead->reference));

        $controller = $this->container->get(LeadController::class);
        $params = ['id' => (string) $id];
        $update = fn (array $post) => $controller->update($this->makeRequest('POST', "/admin/demandes/$id", [], $post), $params);

        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/demandes', ['status' => 'new', 'q' => 'site'])));
        $this->assertHtmlOk($controller->show($this->makeRequest('GET', "/admin/demandes/$id"), $params));
        self::assertSame(200, $controller->export($this->makeRequest('GET', '/admin/demandes/export', ['q' => 'camille']))->statusCode());

        foreach (LeadStatus::cases() as $status) {
            self::assertSame(302, $update(['action' => 'status', 'status' => $status->value, 'internal_notes' => 'note'])->statusCode());
            $status->badgeTone();
        }
        $repository->updateStatusAndNotes($id, LeadStatus::New, null);
        self::assertSame(302, $update(['action' => 'status', 'status' => 'zz'])->statusCode());
        self::assertSame(400, $update(['action' => 'status', 'internal_notes' => ['x']])->statusCode());
        self::assertSame(302, $update(['action' => 'notes', 'internal_notes' => 'suivi'])->statusCode());
        self::assertSame(400, $update(['action' => 'notes'])->statusCode());
        self::assertSame(400, $update(['action' => 'autre'])->statusCode());

        try {
            $controller->show($this->makeRequest('GET', '/admin/demandes/0'), ['id' => '999999999']);
            self::fail('Une demande inconnue ne doit pas s’ouvrir.');
        } catch (HttpException $exception) {
            self::assertSame(404, $exception->statusCode());
        }

        $stats = $this->container->get(LeadStatsRepository::class);
        self::assertGreaterThan(0, array_sum($stats->weeklyCounts()));
        self::assertNotEmpty($stats->recentToProcess());

        // La notification échoue sans adresse de contact, puis quand l'envoi tombe en panne.
        $settings = $this->container->get(Settings::class);
        $address = (string) $settings->get(SettingKey::ContactEmail);
        try {
            $settings->set(SettingKey::ContactEmail, '');
            self::assertFalse($this->container->get(LeadMailer::class)->sendNotification($lead));
        } finally {
            $settings->set(SettingKey::ContactEmail, $address !== '' ? $address : 'contact@example.invalid');
        }

        $mailer = $this->createStub(MailerInterface::class);
        $mailer->method('send')->willThrowException(new RuntimeException('panne'));
        $this->bootKernel();
        $this->container->factory(MailerInterface::class, static fn () => $mailer);
        self::assertFalse($this->container->get(LeadMailer::class)->sendNotification($lead));
    }
}
