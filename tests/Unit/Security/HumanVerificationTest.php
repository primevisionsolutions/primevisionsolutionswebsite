<?php

declare(strict_types=1);

namespace App\Tests\Unit\Security;

use App\Http\Request;
use App\Http\Session\ArraySession;
use App\Infrastructure\Security\HumanVerification;
use PHPUnit\Framework\TestCase;

final class HumanVerificationTest extends TestCase
{
    public function testMathChallengeIsSingleUse(): void
    {
        $session = new ArraySession();
        $check = new HumanVerification($session, '', static fn(string $token): bool => false);
        [$a, $b] = $check->newChallenge('ca');
        $answer = new Request('POST', '/contact', [], ['captcha' => (string) ($a + $b)]);

        self::assertFalse($check->usesTurnstile());
        self::assertTrue($check->passes($answer, 'ca'));
        self::assertFalse($check->passes($answer, 'ca'), 'le même défi ne peut pas servir deux fois');
    }

    public function testWrongOrMissingAnswerFails(): void
    {
        $session = new ArraySession();
        $check = new HumanVerification($session, '', static fn(string $token): bool => true);
        $check->newChallenge('ca', 2, 2, 3, 3);

        self::assertFalse($check->passes(new Request('POST', '/', [], ['captcha' => '6']), 'ca'));
        self::assertArrayNotHasKey('ca', $session->all(), 'défi consommé même en cas d’erreur');
        self::assertFalse($check->passes(new Request('POST', '/', [], ['captcha' => '5']), 'ca'));
    }

    public function testTurnstileIsUsedWhenConfigured(): void
    {
        $seen = [];
        $check = new HumanVerification(new ArraySession(), 'site-key', static function (string $token) use (&$seen): bool {
            $seen[] = $token;

            return $token === 'jeton-valide';
        });

        self::assertTrue($check->usesTurnstile());
        self::assertTrue($check->passes(new Request('POST', '/', [], ['cf-turnstile-response' => 'jeton-valide']), 'ca'));
        self::assertFalse($check->passes(new Request('POST', '/', [], ['cf-turnstile-response' => 'faux']), 'ca'));
        self::assertSame(['jeton-valide', 'faux'], $seen);
    }
}
