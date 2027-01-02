<?php

declare(strict_types=1);

namespace App\Tests\Unit\Chatbot;

use App\Chatbot\Enum\ProviderFailure;
use App\Chatbot\Service\ChatCompletionClient;
use App\Chatbot\Service\ProviderUrlPolicy;
use App\Shared\Security\PublicAddressGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Vérifie l'adaptateur au format OpenAI et le classement des échecs, sans appel réel.
 */
final class ChatCompletionClientTest extends TestCase
{
    public function testSendsAnOpenAiRequestToThePinnedAddress(): void
    {
        $poster = new FakeJsonPoster();

        $result = $this->client($poster)->complete(
            'https://93.184.216.34/openai/v1/',
            'modele-a',
            'cle-secrete',
            [['role' => 'user', 'content' => 'Bonjour']],
            300,
        );

        self::assertNull($result->failure);
        self::assertSame('OK', $result->text);
        self::assertSame(12, $result->tokensSent);
        self::assertSame(3, $result->tokensReceived);
        self::assertSame('https://93.184.216.34/openai/v1/chat/completions', $poster->calls[0]['url']);
        self::assertSame('Bearer cle-secrete', $poster->calls[0]['headers']['Authorization']);
        self::assertSame('modele-a', $poster->calls[0]['payload']['model']);
        self::assertSame(300, $poster->calls[0]['payload']['max_tokens']);
        self::assertSame(20, $poster->calls[0]['timeout']);
        self::assertSame('93.184.216.34', $poster->calls[0]['pin']);
    }

    /** @return iterable<string, array{int, string, ProviderFailure}> */
    public static function badResponses(): iterable
    {
        yield 'clé refusée 401' => [401, '{}', ProviderFailure::Unauthorized];
        yield 'clé refusée 403' => [403, '{}', ProviderFailure::Unauthorized];
        yield 'paiement' => [402, '{}', ProviderFailure::PaymentRequired];
        yield 'limite' => [429, '{}', ProviderFailure::RateLimited];
        yield 'serveur' => [503, '', ProviderFailure::ServerError];
        yield 'redirection' => [302, '', ProviderFailure::Unusable];
        yield 'modèle inconnu' => [404, '{}', ProviderFailure::Unusable];
        yield 'pas du JSON' => [200, '<html>', ProviderFailure::Unusable];
        yield 'réponse vide' => [200, '{"choices":[{"message":{"content":"  "}}]}', ProviderFailure::EmptyResponse];
    }

    #[DataProvider('badResponses')]
    public function testBadResponseIsClassified(int $status, string $body, ProviderFailure $expected): void
    {
        $result = $this->client(new FakeJsonPoster($status, $body))
            ->complete('https://93.184.216.34/v1', 'm', 'cle', [], 10);

        self::assertSame($expected, $result->failure);
        self::assertSame('', $result->text);
    }

    public function testTimeoutIsDistinguishedFromOtherNetworkErrors(): void
    {
        $timeout = $this->client(new FakeJsonPoster(failure: new RuntimeException('x', CURLE_OPERATION_TIMEDOUT)));
        $refused = $this->client(new FakeJsonPoster(failure: new RuntimeException('x', CURLE_COULDNT_CONNECT)));

        self::assertSame(ProviderFailure::Timeout, $timeout->complete('https://93.184.216.34/v1', 'm', 'c', [], 10)->failure);
        self::assertSame(ProviderFailure::Unusable, $refused->complete('https://93.184.216.34/v1', 'm', 'c', [], 10)->failure);
    }

    public function testPrivateAddressIsRefusedAtCallTimeWithoutSendingTheKey(): void
    {
        $poster = new FakeJsonPoster();

        $result = $this->client($poster)->complete('https://192.168.0.10/v1', 'm', 'cle', [], 10);

        self::assertSame(ProviderFailure::UnsafeUrl, $result->failure);
        self::assertSame([], $poster->calls);
    }

    private function client(FakeJsonPoster $poster): ChatCompletionClient
    {
        return new ChatCompletionClient($poster, new ProviderUrlPolicy(new PublicAddressGuard()));
    }
}
