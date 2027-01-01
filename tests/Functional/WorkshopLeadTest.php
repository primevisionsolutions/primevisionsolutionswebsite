<?php

declare(strict_types=1);

namespace App\Tests\Functional;

/**
 * Vérifie /atelier-lead pour style_config et demo_ia, avec JS (JSON) et sans JS (redirection et message visible).
 */
final class WorkshopLeadTest extends FunctionalTestCase
{
    private const array JSON_HEADERS = ['accept' => 'application/json'];

    /** @var list<string> */
    private array $emailsToClean = [];

    protected function setUp(): void
    {
        $this->bootKernel();
        $this->clearRateLimits();
    }

    protected function tearDown(): void
    {
        foreach ($this->emailsToClean as $email) {
            $this->db->execute('DELETE FROM `lead` WHERE email = :e', ['e' => $email]);
        }
        $this->emailsToClean = [];
        $this->clearRateLimits();
    }

    public function testStyleConfigWithAndWithoutJs(): void
    {
        $valid = [
            'source' => 'style_config',
            'activite' => 'conseil',
            'ambiance' => 'clair',
            'couleur' => 'bleu-roi',
            'caractere' => 'moderne',
            'mise_en_page' => 'texte-photo',
            'type' => 'vitrine',
            'nom' => 'Jean Style',
            'consentement' => '1',
        ];
        $this->assertSourceFlow($valid, 'activite', 'inconnue', '/configurateur-style#devis', '/configurateur-style');
    }

    public function testDemoIaWithAndWithoutJs(): void
    {
        $valid = [
            'source' => 'demo_ia',
            'metier' => 'batiment',
            'nom' => 'Jean Demo',
            'consentement' => '1',
        ];
        $this->assertSourceFlow($valid, 'metier', 'inconnu', '/demo-ia#devis', '/demo-ia');
    }

    public function testUnknownSourceWithoutJsRedirectsWithFlashError(): void
    {
        $email = $this->uniqueEmail();
        $token = $this->csrfToken('atelier_lead');
        $res = $this->post('/atelier-lead', [
            '_form' => 'atelier_lead',
            '_token' => $token,
            'source' => 'source_inconnue',
            'nom' => 'Jean Test',
            'email' => $email,
            'consentement' => '1',
        ]);

        self::assertSame(303, $res->statusCode());
        self::assertSame('/', $res->headers()['Location'] ?? null);
        self::assertSame(0, $this->countLeads($email));
    }

    /**
     * @param array<string, string> $basePayload
     */
    private function assertSourceFlow(
        array $basePayload,
        string $choiceField,
        string $invalidChoice,
        string $expectedRedirect,
        string $followPath,
    ): void {
        $token = $this->csrfToken('atelier_lead');

        // 1. Succès en JSON (avec JS)
        $jsonEmail = $this->uniqueEmail();
        $okJson = $this->post('/atelier-lead', array_merge($basePayload, ['_form' => 'atelier_lead', '_token' => $token, 'email' => $jsonEmail]), '', self::JSON_HEADERS);
        self::assertSame(200, $okJson->statusCode());
        self::assertSame(1, $this->countLeads($jsonEmail));
        self::assertNotEmpty($this->sentMails);

        // 2. Choix inconnu en JSON (avec JS)
        $badJsonEmail = $this->uniqueEmail();
        $badJson = $this->post('/atelier-lead', array_merge($basePayload, ['_form' => 'atelier_lead', '_token' => $token, 'email' => $badJsonEmail, $choiceField => $invalidChoice]), '', self::JSON_HEADERS);
        self::assertSame(422, $badJson->statusCode());
        self::assertSame(0, $this->countLeads($badJsonEmail));

        // 3. Succès sans JS (303 + message de confirmation)
        $htmlEmail = $this->uniqueEmail();
        $okHtml = $this->post('/atelier-lead', array_merge($basePayload, ['_form' => 'atelier_lead', '_token' => $token, 'email' => $htmlEmail]));
        self::assertSame(303, $okHtml->statusCode());
        self::assertSame($expectedRedirect, $okHtml->headers()['Location'] ?? null);
        self::assertSame(1, $this->countLeads($htmlEmail));
        $confirmPage = $this->get($followPath)->content();
        self::assertSame(1, preg_match('/<p class="site-lead-status" role="status">([^<]+)<\/p>/', $confirmPage, $m));
        self::assertNotSame('', trim($m[1]));

        // 4. Choix inconnu sans JS (303 + message d'erreur visible dans .site-lead-status)
        $badHtmlEmail = $this->uniqueEmail();
        $badHtml = $this->post('/atelier-lead', array_merge($basePayload, ['_form' => 'atelier_lead', '_token' => $token, 'email' => $badHtmlEmail, $choiceField => $invalidChoice]));
        self::assertSame(303, $badHtml->statusCode());
        self::assertSame($expectedRedirect, $badHtml->headers()['Location'] ?? null);
        self::assertSame(0, $this->countLeads($badHtmlEmail));
        $errorPage = $this->get($followPath)->content();
        self::assertSame(1, preg_match('/<p class="site-lead-status" role="status">([^<]+)<\/p>/', $errorPage, $errMatch));
        self::assertNotSame('', trim($errMatch[1]), 'Le message d’erreur sans JS doit être affiché dans .site-lead-status.');
    }

    private function uniqueEmail(): string
    {
        $email = 'ws_' . bin2hex(random_bytes(5)) . '@example.invalid';
        $this->emailsToClean[] = $email;

        return $email;
    }

    private function countLeads(string $email): int
    {
        $row = $this->db->fetchOne('SELECT COUNT(*) AS c FROM `lead` WHERE email = :e', ['e' => $email]);

        return (int) ($row['c'] ?? 0);
    }
}
