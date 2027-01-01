<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Core\Http\Response;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Vérifie les 6 formulaires publics : succès, champ manquant, trop long, sans CSRF, piège, limite et panne e-mail.
 */
final class FormsTest extends FunctionalTestCase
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
            $this->db->execute('DELETE FROM newsletter_subscriber WHERE email = :e', ['e' => $email]);
        }
        $this->emailsToClean = [];
        $this->clearRateLimits();
    }

    /**
     * @return iterable<string, array{string, string, array<string, mixed>, string, int, string}>
     */
    public static function formSpecs(): iterable
    {
        yield 'contact' => [
            '/contact', 'contact_request',
            ['service' => 'web', 'message' => 'Bonjour, je souhaite un devis complet pour un site vitrine.', 'nom' => 'Jean Test', 'consentement' => '1'],
            'message', 3001, 'lead',
        ];
        yield 'page_lead' => [
            '/demande', 'lead_form',
            ['nom' => 'Jean Test', 'projet' => 'Création d’un portail client sur mesure avec espace membre.', 'service' => 'web', 'consent' => '1'],
            'projet', 3001, 'lead',
        ];
        yield 'estimate_lead' => [
            '/simulateur-lead', 'estimate_lead',
            ['service' => 'web', 'palier' => '1', 'elements' => '6', 'nom' => 'Jean Test', 'consentement' => '1'],
            'note', 1201, 'lead',
        ];
        yield 'workshop_lead' => [
            '/atelier-lead', 'atelier_lead',
            ['source' => 'mobile_sim', 'idee' => 'reservation', 'taille' => 'premier-lancement', 'couleur' => 'bleu', 'iphone' => '1', 'nom' => 'Jean Test', 'consentement' => '1'],
            'note', 1201, 'lead',
        ];
        yield 'audit_lead' => [
            '/audit-lead', 'audit_lead',
            ['url' => 'https://example.com', 'nom' => 'Jean Test', 'consentement' => '1'],
            'objectif', 1201, 'lead',
        ];
        yield 'newsletter' => [
            '/newsletter', 'newsletter',
            [],
            'email', 260, 'newsletter',
        ];
    }

    /**
     * @param array<string, mixed> $basePayload
     */
    #[DataProvider('formSpecs')]
    public function testValidSubmissionMissingTooLongHoneypotCsrfAndRateLimit(
        string $path,
        string $formName,
        array $basePayload,
        string $longField,
        int $longLength,
        string $table,
    ): void {
        $email = $this->uniqueEmail();
        $isJson = $path !== '/contact';
        $headers = $isJson ? self::JSON_HEADERS : [];
        $token = $this->csrfToken($formName);
        $valid = array_merge($basePayload, ['_form' => $formName, '_token' => $token, 'email' => $email]);

        // 1. Envoi correct
        $ok = $this->post($path, $valid, '', $headers);
        self::assertSame($isJson ? 200 : 303, $ok->statusCode(), "Succès attendu sur $path");
        self::assertSame(1, $this->countByEmail($table, $email), "Ligne absente en base pour $path");
        self::assertNotEmpty($this->sentMails, "Aucun e-mail envoyé pour $path");

        // 2. Sans jeton CSRF -> 403
        $noCsrf = $valid;
        unset($noCsrf['_token']);
        $csrfRes = $this->post($path, $noCsrf, '', $headers);
        self::assertSame(403, $csrfRes->statusCode(), "403 CSRF attendu sur $path");

        // 3. Champ manquant -> 422
        $missing = $valid;
        unset($missing['email']);
        $missingRes = $this->post($path, $missing, '', $headers);
        self::assertSame(422, $missingRes->statusCode(), "422 champ manquant attendu sur $path");

        // 4. Champ trop long -> 422
        $tooLong = $valid;
        $tooLong[$longField] = $longField === 'email'
            ? str_repeat('a', $longLength) . '@example.invalid'
            : str_repeat('a', $longLength);
        $longRes = $this->post($path, $tooLong, '', $headers);
        self::assertSame(422, $longRes->statusCode(), "422 champ trop long attendu sur $path");

        // 5. Champ piège (honeypot) rempli -> OK silencieux, rien ajouté en base
        $trapEmail = $this->uniqueEmail();
        $trap = array_merge($valid, ['email' => $trapEmail, 'website' => 'https://spam.example']);
        $trapRes = $this->post($path, $trap, '', $headers);
        self::assertSame($isJson ? 200 : 303, $trapRes->statusCode(), "Honeypot silencieux attendu sur $path");
        self::assertSame(0, $this->countByEmail($table, $trapEmail), "Honeypot enregistré en base sur $path");

        // 6. Limite dépassée -> 429
        $status = 0;
        for ($i = 0; $i < 12; $i++) {
            $res = $this->post($path, array_merge($valid, ['email' => $this->uniqueEmail()]), '', $headers);
            $status = $res->statusCode();
            if ($status === 429) {
                break;
            }
        }
        self::assertSame(429, $status, "429 attendu après saturation sur $path");
    }

    /**
     * @param array<string, mixed> $basePayload
     */
    #[DataProvider('formSpecs')]
    public function testMailerFailureDoesNotReturn500(
        string $path,
        string $formName,
        array $basePayload,
        string $longField,
        int $longLength,
        string $table,
    ): void {
        $this->bootKernel([], mailShouldFail: true);
        $this->clearRateLimits();
        $email = $this->uniqueEmail();
        $isJson = $path !== '/contact';
        $payload = array_merge($basePayload, ['_form' => $formName, '_token' => $this->csrfToken($formName), 'email' => $email]);

        $res = $this->post($path, $payload, '', $isJson ? self::JSON_HEADERS : []);
        self::assertInstanceOf(Response::class, $res);
        self::assertLessThan(500, $res->statusCode(), "Erreur 500 inattendue si le mailer échoue sur $path");
        self::assertSame(1, $this->countByEmail($table, $email), "L’enregistrement doit rester sauvegardé sur $path");
    }

    private function uniqueEmail(): string
    {
        $email = 'func_' . bin2hex(random_bytes(5)) . '@example.invalid';
        $this->emailsToClean[] = $email;

        return $email;
    }

    private function countByEmail(string $table, string $email): int
    {
        $sql = $table === 'newsletter'
            ? 'SELECT COUNT(*) AS c FROM newsletter_subscriber WHERE email = :e'
            : 'SELECT COUNT(*) AS c FROM `lead` WHERE email = :e';
        $row = $this->db->fetchOne($sql, ['e' => $email]);

        return (int) ($row['c'] ?? 0);
    }
}
