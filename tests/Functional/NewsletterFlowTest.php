<?php

declare(strict_types=1);

namespace App\Tests\Functional;

/**
 * Vérifie le cycle complet de la newsletter : inscription, lecture GET sans effet, confirmation, réutilisation, désinscription.
 */
final class NewsletterFlowTest extends FunctionalTestCase
{
    private const array JSON_HEADERS = ['accept' => 'application/json'];

    /** @var list<string> */
    private array $emailsToClean = [];

    protected function setUp(): void
    {
        $this->bootKernel(['APP_URL' => 'https://primevisionsolutions.fr']);
        $this->clearRateLimits();
    }

    protected function tearDown(): void
    {
        foreach ($this->emailsToClean as $email) {
            $this->db->execute('DELETE FROM newsletter_subscriber WHERE email = :e', ['e' => $email]);
        }
        $this->emailsToClean = [];
        $this->clearRateLimits();
    }

    public function testSubscribeConfirmReuseAndUnsubscribeFlow(): void
    {
        $email = 'nl_flow_' . bin2hex(random_bytes(5)) . '@example.invalid';
        $this->emailsToClean[] = $email;

        // 1. Inscription -> pending + e-mail de confirmation contenant le jeton (48 hex).
        $subRes = $this->post('/newsletter', [
            '_form' => 'newsletter',
            '_token' => $this->csrfToken('newsletter'),
            'email' => $email,
        ], '', self::JSON_HEADERS);
        self::assertSame(200, $subRes->statusCode());

        $row = $this->db->fetchOne('SELECT id, status, confirmed_at FROM newsletter_subscriber WHERE email = :e', ['e' => $email]);
        self::assertNotNull($row);
        self::assertSame('pending', $row['status']);
        self::assertNull($row['confirmed_at']);
        self::assertNotEmpty($this->sentMails);

        $token = $this->extractTokenFromMail($this->sentMails[0]->textBody);
        self::assertSame(48, strlen($token));

        // 2. GET /newsletter?a=confirm&t=<token> -> 200, aucune mutation (reste pending).
        $getConfirm = $this->get('/newsletter', ['a' => 'confirm', 't' => $token], ['host' => 'primevisionsolutions.fr'], true);
        self::assertSame(200, $getConfirm->statusCode());
        self::assertStringContainsString('/newsletter/confirmation', $getConfirm->content());
        $afterGet = $this->db->fetchOne('SELECT status FROM newsletter_subscriber WHERE email = :e', ['e' => $email]);
        self::assertSame('pending', $afterGet['status'] ?? null);

        // 3. POST /newsletter/confirmation -> 303 /newsletter, statut confirmed.
        $confirmRes = $this->post('/newsletter/confirmation', [
            '_form' => 'newsletter_link',
            '_token' => $this->csrfToken('newsletter_link'),
            't' => $token,
        ]);
        self::assertSame(303, $confirmRes->statusCode());
        self::assertSame('/newsletter', $confirmRes->headers()['Location'] ?? null);
        $confirmed = $this->db->fetchOne('SELECT status, confirmed_at FROM newsletter_subscriber WHERE email = :e', ['e' => $email]);
        self::assertSame('confirmed', $confirmed['status'] ?? null);
        self::assertNotNull($confirmed['confirmed_at'] ?? null);

        // 4. Lien déjà utilisé : un second clic réussit de façon idempotente sans modifier confirmed_at.
        $firstConfirmedAt = (string) $confirmed['confirmed_at'];
        $reuseRes = $this->post('/newsletter/confirmation', [
            '_form' => 'newsletter_link',
            '_token' => $this->csrfToken('newsletter_link'),
            't' => $token,
        ]);
        self::assertSame(303, $reuseRes->statusCode());
        $reused = $this->db->fetchOne('SELECT status, confirmed_at FROM newsletter_subscriber WHERE email = :e', ['e' => $email]);
        self::assertSame('confirmed', $reused['status'] ?? null);
        self::assertSame($firstConfirmedAt, $reused['confirmed_at'] ?? null);

        // 5. Désinscription : GET puis POST /newsletter/desinscrire -> unsubscribed.
        $getUnsub = $this->get('/newsletter', ['a' => 'unsub', 't' => $token], ['host' => 'primevisionsolutions.fr'], true);
        self::assertSame(200, $getUnsub->statusCode());
        self::assertStringContainsString('/newsletter/desinscription', $getUnsub->content());

        $unsubRes = $this->post('/newsletter/desinscription', [
            '_form' => 'newsletter_link',
            '_token' => $this->csrfToken('newsletter_link'),
            't' => $token,
        ]);
        self::assertSame(303, $unsubRes->statusCode());
        $unsubRow = $this->db->fetchOne('SELECT status FROM newsletter_subscriber WHERE email = :e', ['e' => $email]);
        self::assertSame('unsubscribed', $unsubRow['status'] ?? null);

        // 6. Jeton invalide -> état expiré/invalide sans modifier la base.
        $invalidGet = $this->get('/newsletter', ['a' => 'confirm', 't' => str_repeat('0', 48)], ['host' => 'primevisionsolutions.fr'], true);
        self::assertSame(200, $invalidGet->statusCode());
        self::assertStringNotContainsString('/newsletter/confirmation', $invalidGet->content());
    }

    private function extractTokenFromMail(string $textBody): string
    {
        if (preg_match('/[?&]t=([a-f0-9]{48})/i', $textBody, $m) === 1) {
            return strtolower($m[1]);
        }
        self::fail('Jeton de newsletter introuvable dans le courriel : ' . $textBody);
    }
}
