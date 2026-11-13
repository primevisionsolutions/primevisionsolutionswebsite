<?php

declare(strict_types=1);

namespace App\Tests\Unit\Leads;

use App\Http\Request;
use App\Http\Response;
use App\Http\RouteMatch;
use App\Http\Session\Session;
use App\Infrastructure\Mail\InMemoryMailer;
use App\Infrastructure\Security\RateLimiter;
use App\Leads\ContactRequestRepository;
use App\Leads\Form\ChatbotLeadForm;
use App\Leads\Form\WorkshopLeadForm;
use App\Leads\LeadController;
use App\Leads\LeadForm;
use App\Leads\LeadNotifier;
use App\Support\Clock;
use DateTimeImmutable;
use PDO;
use PHPUnit\Framework\TestCase;

final class LeadControllerTest extends TestCase
{
    private ArraySession $session;
    private InMemoryMailer $mailer;
    private PDO $pdo;
    private bool $rateLimitAllows = true;

    protected function setUp(): void
    {
        $this->session = new ArraySession();
        $this->mailer = new InMemoryMailer();
        $this->pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->pdo->exec('CREATE TABLE contact_requests (id INTEGER PRIMARY KEY, name TEXT, email TEXT, phone TEXT, company TEXT,
            subject TEXT, message TEXT, service_code TEXT, status TEXT, consent_at TEXT)');
    }

    /** @param array<string, mixed>|null $body */
    private function call(LeadForm $form, ?array $body, string $method = 'POST'): Response
    {
        $limiter = new class ($this) implements RateLimiter {
            public function __construct(private readonly LeadControllerTest $test) {}

            public function allow(string $action, int $max, int $windowSeconds): bool
            {
                return $this->test->rateLimitAllows();
            }
        };
        $clock = new class implements Clock {
            public function now(): DateTimeImmutable
            {
                return new DateTimeImmutable('2026-11-13 10:00:00');
            }
        };
        $controller = new LeadController(
            $form,
            $this->session,
            $limiter,
            $clock,
            static fn(int $b, int $d): ?array => $body,
            static fn(): string => 'fr',
            'contact@example.test',
        );

        return $controller(new Request($method, '/lead'), RouteMatch::page('lead'));
    }

    public function rateLimitAllows(): bool
    {
        return $this->rateLimitAllows;
    }

    private function repository(bool $available = true): ContactRequestRepository
    {
        return new ContactRequestRepository(static fn(): bool => $available, fn(): PDO => $this->pdo);
    }

    private function chatbot(bool $dbAvailable = true): ChatbotLeadForm
    {
        return new ChatbotLeadForm(
            $this->repository($dbAvailable),
            new LeadNotifier($this->mailer),
            ['web' => ['Sites web', 'desc']],
            ['web' => ['', [['Essentiel', 790, '1 à 2 semaines', []]]]],
        );
    }

    /** @return array<string, mixed> */
    private static function json(Response $response): array
    {
        return (array) json_decode($response->body(), true);
    }

    /** @return array<string, mixed> */
    private function validChatbotInput(): array
    {
        return ['csrf' => 'jeton', 'name' => 'Jean Test', 'phone' => '0102030405', 'email' => 'jean@example.com', 'service' => 'web', 'consent' => true];
    }

    public function testRejectsGet(): void
    {
        $response = $this->call($this->chatbot(), null, 'GET');

        self::assertSame(405, $response->status());
        self::assertSame('no-store, max-age=0', $response->headers()['Cache-Control']);
    }

    public function testRejectsInvalidCsrf(): void
    {
        $this->session->set('pvs_chat_csrf', 'jeton');

        self::assertSame(403, $this->call($this->chatbot(), ['csrf' => 'autre'])->status());
    }

    public function testHoneypotSilentlyAccepts(): void
    {
        $this->session->set('pvs_chat_csrf', 'jeton');
        $response = $this->call($this->chatbot(), ['csrf' => 'jeton', 'website' => 'spam']);

        self::assertSame(200, $response->status());
        self::assertSame([], $this->mailer->sent);
    }

    public function testRateLimitPerSession(): void
    {
        $this->session->set('pvs_chat_csrf', 'jeton');
        $now = (new DateTimeImmutable('2026-11-13 10:00:00'))->getTimestamp();
        $this->session->set('pvs_chat_submits', [$now - 10, $now - 20, $now - 30, $now - 40]);

        self::assertSame(429, $this->call($this->chatbot(), $this->validChatbotInput())->status());
    }

    public function testRateLimitPerIp(): void
    {
        $this->session->set('pvs_chat_csrf', 'jeton');
        $this->rateLimitAllows = false;

        self::assertSame(429, $this->call($this->chatbot(), $this->validChatbotInput())->status());
    }

    public function testChatbotSuccessStoresSendsMailAndRotatesToken(): void
    {
        $this->session->set('pvs_chat_csrf', 'jeton');
        $response = $this->call($this->chatbot(), $this->validChatbotInput());
        $data = self::json($response);

        self::assertSame(200, $response->status());
        self::assertTrue($data['ok']);
        self::assertTrue($data['mail_sent']);
        self::assertNotSame('jeton', $data['next_csrf']);
        self::assertSame($data['next_csrf'], $this->session->get('pvs_chat_csrf'));

        $statement = $this->pdo->query('SELECT * FROM contact_requests');
        self::assertNotFalse($statement);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        self::assertIsArray($row);
        self::assertSame('Jean Test', $row['name']);
        self::assertSame('web', $row['service_code']);
        self::assertSame('Rendez-vous demandé : Sites web', $row['subject']);
        self::assertStringContainsString('Essentiel : à partir de 790 € HT', (string) $row['message']);

        self::assertCount(1, $this->mailer->sent);
        $mail = $this->mailer->sent[0];
        self::assertSame('contact@example.test', $mail->to);
        self::assertSame('jean@example.com', $mail->replyTo);
        self::assertStringContainsString('Consentement donné le : 2026-11-13 10:00:00', $mail->body);
        self::assertCount(1, (array) $this->session->get('pvs_chat_submits'));
    }

    public function testChatbotWithoutDatabase(): void
    {
        $this->session->set('pvs_chat_csrf', 'jeton');

        self::assertSame(503, $this->call($this->chatbot(dbAvailable: false), $this->validChatbotInput())->status());
        self::assertSame([], $this->mailer->sent);
    }

    public function testChatbotValidationErrors(): void
    {
        $this->session->set('pvs_chat_csrf', 'jeton');
        foreach (['name' => '', 'phone' => '', 'email' => 'invalide', 'consent' => false] as $field => $value) {
            $input = [$field => $value] + $this->validChatbotInput();
            self::assertSame(422, $this->call($this->chatbot(), $input)->status(), "champ {$field}");
        }
    }

    public function testWorkshopStyleBriefAndLanguageFromBody(): void
    {
        $this->session->set('pvs_atelier_csrf', 'jeton');
        $form = new WorkshopLeadForm($this->repository(), new LeadNotifier($this->mailer));
        $response = $this->call($form, [
            'csrf' => 'jeton', 'lang' => 'en', 'source' => 'style_config', 'name' => 'Jane', 'email' => 'jane@example.com',
            'consent' => true, 'note' => "Ligne 1\r\nLigne 2",
            'config' => ['project_type' => 'shop', 'mood_label' => 'Chic', 'palette_label' => 'Noir', 'features' => ['Blog', '', 'Avis']],
        ]);
        $data = self::json($response);

        self::assertSame(200, $response->status());
        self::assertMatchesRegularExpression('/^STY-20261113-[A-F0-9]{4}$/', (string) $data['ref']);
        self::assertStringStartsWith('Your visual direction', (string) $data['message']);
        self::assertArrayNotHasKey('next_csrf', $data);
        self::assertSame('jeton', $this->session->get('pvs_atelier_csrf'));

        $statement = $this->pdo->query('SELECT subject, message, service_code FROM contact_requests');
        self::assertNotFalse($statement);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        self::assertIsArray($row);
        self::assertSame('shop', $row['service_code']);
        self::assertStringContainsString('Chic · Noir', (string) $row['subject']);
        self::assertStringContainsString('Fonctionnalités souhaitées sur le site : Blog, Avis', (string) $row['message']);
        self::assertStringContainsString("Message / inspirations complémentaires :\nLigne 1\nLigne 2", (string) $row['message']);
    }

    public function testWorkshopUnknownSource(): void
    {
        $this->session->set('pvs_atelier_csrf', 'jeton');
        $form = new WorkshopLeadForm($this->repository(), new LeadNotifier($this->mailer));

        self::assertSame(400, $this->call($form, ['csrf' => 'jeton', 'source' => 'autre'])->status());
    }
}

final class ArraySession implements Session
{
    /** @var array<string, mixed> */
    private array $data = [];

    public function start(): void {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }
}
