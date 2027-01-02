<?php

declare(strict_types=1);

namespace App\Tests\Functional\Newsletter;

use App\Core\Http\HttpException;
use App\Core\Http\Request;
use App\Core\Mail\MailerInterface;
use App\Shared\Security\Honeypot;
use App\Newsletter\Controller\Admin\SubscriberController;
use App\Newsletter\Controller\Site\SubscribeController;
use App\Newsletter\Controller\Site\SubscriptionLinkController;
use App\Newsletter\Enum\SubscriberStatus;
use App\Newsletter\Repository\NewsletterSubscriberRepository;
use App\Newsletter\Service\NewsletterMailer;
use App\Newsletter\Service\SubscriptionLinkService;
use App\Newsletter\Service\SubscriptionService;
use App\Tests\Functional\AdminFunctionalTestCase;
use App\Tests\Support\Fakes;
use PDOException;
use RuntimeException;

/**
 * Suit un abonnement : inscription, liens reçus par e-mail et gestion dans le tableau de bord.
 */
final class SubscriberJourneyTest extends AdminFunctionalTestCase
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
        Fakes::reset();
        $this->db->execute('DROP TRIGGER IF EXISTS essai_refus');
        $this->db->execute('DELETE FROM newsletter_subscriber WHERE email = :e', ['e' => $this->email]);
        $this->clearRateLimits();
        $this->tearDownAdmin();
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, string> $headers
     */
    private function publicPost(array $post, array $headers = []): Request
    {
        return new Request('POST', '/newsletter', [], $post, [], ['host' => 'localhost'] + $headers, [], '', '127.0.0.1', false);
    }

    private function id(): int
    {
        return (int) $this->db->fetchOne('SELECT id FROM newsletter_subscriber WHERE email = :e', ['e' => $this->email])['id'];
    }

    private function breakMail(): void
    {
        $mailer = $this->createStub(MailerInterface::class);
        $mailer->method('send')->willThrowException(new RuntimeException('panne'));
        $this->bootKernel();
        $this->container->factory(MailerInterface::class, static fn () => $mailer);
    }

    public function testSubscriptionForm(): void
    {
        $controller = $this->container->get(SubscribeController::class);
        $submit = fn (array $post, array $headers = []): int => $controller->subscribe($this->publicPost($post, $headers))->statusCode();

        self::assertSame(303, $submit(['email' => $this->email, '_return' => '/contact#haut']));
        self::assertSame(303, $submit(['email' => 'faux', '_return' => 'https://ailleurs.invalid']));
        self::assertSame(422, $submit(['email' => ['x']], ['accept' => 'application/json']));

        $service = $this->container->get(SubscriptionService::class);
        $service->subscribe($this->email);
        $this->db->execute('UPDATE newsletter_subscriber SET last_sent_at = NULL WHERE email = :e', ['e' => $this->email]);
        $service->subscribe($this->email);
        $this->db->execute("UPDATE newsletter_subscriber SET last_sent_at = '2000-01-01 00:00:00' WHERE email = :e", ['e' => $this->email]);
        $service->subscribe($this->email);
        self::assertSame(1, count($this->db->fetchAll('SELECT id FROM newsletter_subscriber WHERE email = :e', ['e' => $this->email])));

        // Le piège à robots répond comme un succès, sans rien enregistrer.
        self::assertSame(303, $submit(['email' => 'robot@example.invalid', Honeypot::DEFAULT_FIELD => 'rempli']));
        $this->exhaustIpRateLimit('newsletter_ip', 'newsletter', '127.0.0.1', 100);
        self::assertSame(429, $submit(['email' => $this->email], ['accept' => 'application/json']));

        $this->breakMail();
        self::assertFalse($this->container->get(NewsletterMailer::class)->sendConfirmation($this->id(), $this->email, str_repeat('a', 48)));
        $this->db->execute('UPDATE newsletter_subscriber SET last_sent_at = NULL WHERE email = :e', ['e' => $this->email]);
        $this->container->get(SubscriptionService::class)->subscribe($this->email);
        self::assertNull($this->db->fetchOne('SELECT last_sent_at FROM newsletter_subscriber WHERE email = :e', ['e' => $this->email])['last_sent_at']);
    }

    public function testTwoSignUpsAtTheSameTime(): void
    {
        // Entre la recherche et l'enregistrement, une autre requête inscrit la même adresse.
        Fakes::set('App\\Newsletter\\Service\\random_bytes', function (int $length): string {
            Fakes::reset();
            $this->container->get(NewsletterSubscriberRepository::class)->insertPending($this->email, hash('sha256', $this->email), 'essai');

            return \random_bytes($length);
        });
        $this->container->get(SubscriptionService::class)->subscribe($this->email);
        self::assertSame(1, count($this->db->fetchAll('SELECT id FROM newsletter_subscriber WHERE email = :e', ['e' => $this->email])));

        // Une autre panne de la base n'est pas prise pour un doublon.
        $this->db->execute('DELETE FROM newsletter_subscriber WHERE email = :e', ['e' => $this->email]);
        $this->db->execute("CREATE TRIGGER essai_refus BEFORE INSERT ON newsletter_subscriber FOR EACH ROW SIGNAL SQLSTATE '45000'");
        $this->expectException(PDOException::class);
        $this->container->get(SubscriptionService::class)->subscribe($this->email);
    }

    public function testLinksFromTheEmail(): void
    {
        $token = bin2hex(random_bytes(24));
        $this->container->get(NewsletterSubscriberRepository::class)->insertPending($this->email, hash('sha256', $token), 'essai');
        $links = $this->container->get(SubscriptionLinkService::class);
        $controller = $this->container->get(SubscriptionLinkController::class);
        $show = fn (array $query): int => $controller->show($this->makeRequest('GET', '/newsletter', $query))->statusCode();

        self::assertTrue($links->isUsable($token));
        self::assertFalse($links->confirm('faux'));
        self::assertFalse($links->unsubscribe(str_repeat('0', 48)));
        foreach ([[], ['a' => 'confirm', 't' => $token], ['a' => 'unsub', 't' => 'faux'], ['t' => ['x']]] as $query) {
            self::assertSame(200, $show($query));
        }
        foreach (['confirm', 'unsubscribe'] as $action) {
            self::assertSame(303, $controller->$action($this->publicPost(['t' => $token]))->statusCode());
            self::assertSame(200, $show([]));
            self::assertSame(303, $controller->$action($this->publicPost(['t' => 'faux']))->statusCode());
        }
    }

    public function testFollowUpInTheDashboard(): void
    {
        $repository = $this->container->get(NewsletterSubscriberRepository::class);
        $repository->insertPending($this->email, hash('sha256', $this->email), 'pied-de-page');
        $id = $this->id();
        $controller = $this->container->get(SubscriberController::class);
        $params = ['id' => (string) $id];
        $update = fn (string $action): int => $controller
            ->update($this->makeRequest('POST', "/admin/newsletter/$id", [], ['action' => $action]), $params)
            ->statusCode();

        $this->assertHtmlOk($controller->index($this->makeRequest('GET', '/admin/newsletter', ['status' => 'pending', 'q' => $this->email])));
        $this->assertHtmlOk($controller->showEdit($this->makeRequest('GET', "/admin/newsletter/$id", ['supprimer' => '1']), $params));

        self::assertSame(302, $update('resubscribe'));
        self::assertSame(302, $update('resubscribe'));
        $repository->markConfirmed($id);
        self::assertSame(302, $update('resubscribe'));
        self::assertGreaterThan(0, $repository->countConfirmed());
        self::assertSame(200, $controller->export($this->makeRequest('GET', '/admin/newsletter/export'))->statusCode());
        self::assertSame(302, $update('unsubscribe'));
        self::assertSame(400, $update('autre'));
        foreach (SubscriberStatus::cases() as $status) {
            $status->labelKey();
            $status->badgeTone();
        }

        $this->breakMail();
        $this->actAs($this->admin);
        $repository = $this->container->get(NewsletterSubscriberRepository::class);
        $repository->clearLastSent($id);
        $controller = $this->container->get(SubscriberController::class);
        self::assertSame(302, $controller->update($this->makeRequest('POST', "/admin/newsletter/$id", [], ['action' => 'resubscribe']), $params)->statusCode());

        $this->actAs($this->editor);
        try {
            $controller->update($this->makeRequest('POST', "/admin/newsletter/$id", [], ['action' => 'delete']), $params);
            self::fail('Un éditeur ne doit pas supprimer un abonné.');
        } catch (HttpException $exception) {
            self::assertSame(403, $exception->statusCode());
        }
        $this->actAs($this->admin);
        self::assertSame(302, $update('delete'));
        try {
            $controller->showEdit($this->makeRequest('GET', "/admin/newsletter/$id"), $params);
            self::fail('Un abonné supprimé ne doit plus s’ouvrir.');
        } catch (HttpException $exception) {
            self::assertSame(404, $exception->statusCode());
        }
    }
}
