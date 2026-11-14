<?php

declare(strict_types=1);

namespace App\Tests\Unit\Contact;

use App\Contact\QuoteOptions;
use App\Contact\QuoteRequestForm;
use App\Contact\QuoteRequestService;
use App\Contact\QuoteSubmission;
use App\Http\Request;
use App\Infrastructure\Mail\InMemoryMailer;
use App\Leads\ContactRequestRepository;
use App\Support\Translator;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class QuoteRequestTest extends TestCase
{
    private const SERVICES = ['site' => ['Site vitrine'], 'ecom' => ['Boutique en ligne']];

    private function form(): QuoteRequestForm
    {
        $t = new Translator(static fn(string $key, ?string $fallback): string => $fallback ?? '['.$key.']');

        return new QuoteRequestForm(QuoteOptions::fromTranslator($t), self::SERVICES, $t);
    }

    /** @return array<string, string> */
    private function validPost(): array
    {
        return [
            'nom' => 'Jeanne Martin', 'email' => 'jeanne@example.test', 'tel' => '06 12 34 56 78', 'entreprise' => 'Atelier JM',
            'service' => 'site', 'message' => "Bonjour,\r\nje souhaite un site.", 'site' => 'atelier-jm.fr',
            'type' => 'refonte', 'budget' => 'm', 'delai' => 'inconnu', 'offre' => '<b>Pack Essentiel</b>',
        ];
    }

    public function testPrefillKeepsOnlyKnownValuesFromTheUrl(): void
    {
        $v = $this->form()->prefill(new Request('GET', '/contact', [
            'service' => 'ecom', 'budget' => 'xl', 'delai' => 'jamais', 'offre' => "Pack\nPro", 'msg' => "Ligne 1\r\nLigne 2\x07",
        ]));

        self::assertSame('ecom', $v['service']);
        self::assertSame('xl', $v['budget']);
        self::assertSame('flex', $v['delai'], 'valeur inconnue : réponse par défaut');
        self::assertSame('Pack Pro', $v['offre']);
        self::assertSame("Ligne 1\nLigne 2", $v['message']);
        self::assertSame('', $this->form()->prefill(new Request('GET', '/contact', ['service' => 'inconnu']))['service']);
    }

    public function testSubmittedValuesAreCleanedAndNormalized(): void
    {
        $v = $this->form()->submitted(new Request('POST', '/contact', [], $this->validPost()));

        self::assertSame('https://atelier-jm.fr', $v['site']);
        self::assertSame('Pack Essentiel', $v['offre']);
        self::assertSame("Bonjour,\nje souhaite un site.", $v['message']);
        self::assertSame('refonte', $v['type']);
        self::assertSame('flex', $v['delai']);
        self::assertSame([], $this->form()->validate($v, true));
    }

    public function testValidationReportsErrorsInFormOrder(): void
    {
        $v = $this->form()->submitted(new Request('POST', '/contact', [], [
            'nom' => '', 'email' => 'pas-un-email', 'tel' => 'abc', 'entreprise' => str_repeat('x', 191),
            'service' => 'inconnu', 'message' => 'court', 'site' => 'pas une url',
        ]));

        self::assertSame(
            ['nom', 'email', 'tel', 'entreprise', 'service', 'message', 'site', 'consent'],
            array_keys($this->form()->validate($v, false)),
        );
        self::assertSame('190 max', $this->form()->validate($v, false)['entreprise']);
    }

    public function testServiceSavesTheRequestThenEmailsTheAgency(): void
    {
        $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('CREATE TABLE contact_requests (id INTEGER PRIMARY KEY, name TEXT, email TEXT, phone TEXT, company TEXT,
            subject TEXT, message TEXT, service_code TEXT, status TEXT, consent_at TEXT)');
        $mailer = new InMemoryMailer();
        $form = $this->form();
        $service = new QuoteRequestService(
            new ContactRequestRepository(static fn(): bool => true, static fn(): PDO => $pdo),
            $mailer,
            $form->options(),
            self::SERVICES,
            'agence@example.test',
        );

        $result = $service->submit($form->submitted(new Request('POST', '/contact', [], $this->validPost())));

        self::assertTrue($result->succeeded());
        self::assertSame('Site vitrine', $result->serviceLabel);
        $statement = $pdo->query('SELECT * FROM contact_requests');
        self::assertNotFalse($statement);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        self::assertIsArray($row);
        self::assertSame('Demande de devis : Site vitrine', $row['subject']);
        self::assertStringContainsString("---\nType de projet : [ct.qt.refonte]", (string) $row['message']);
        self::assertStringContainsString('Offre qui m’intéresse : Pack Essentiel', (string) $row['message']);
        self::assertNotNull($row['consent_at']);
        self::assertCount(1, $mailer->sent);
        self::assertSame('agence@example.test', $mailer->sent[0]->to);
        self::assertSame('jeanne@example.test', $mailer->sent[0]->replyTo);
        self::assertStringStartsWith("Nom : Jeanne Martin\nE-mail : jeanne@example.test\n", $mailer->sent[0]->body);
    }

    public function testServiceReportsFailures(): void
    {
        $form = $this->form();
        $values = $form->submitted(new Request('POST', '/contact', [], $this->validPost()));

        $broken = new QuoteRequestService(
            new ContactRequestRepository(static fn(): bool => true, static fn(): PDO => throw new RuntimeException('base indisponible')),
            $mailer = new InMemoryMailer(),
            $form->options(),
            self::SERVICES,
            'agence@example.test',
        );
        $previous = ini_set('error_log', '/dev/null');
        try {
            self::assertSame(QuoteSubmission::NOT_SAVED, $broken->submit($values)->status);
            self::assertSame([], $mailer->sent, 'aucun e-mail si l’enregistrement échoue');

            $noDatabase = new QuoteRequestService(
                new ContactRequestRepository(static fn(): bool => false, static fn(): PDO => throw new RuntimeException()),
                new InMemoryMailer(false),
                $form->options(),
                self::SERVICES,
                'agence@example.test',
            );
            self::assertSame(QuoteSubmission::NOT_SENT, $noDatabase->submit($values)->status);
        } finally {
            ini_set('error_log', $previous === false ? '' : $previous);
        }
    }
}
