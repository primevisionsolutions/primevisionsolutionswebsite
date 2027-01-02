<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

use App\Chatbot\Dto\CompletionResult;
use App\Chatbot\Dto\RelayedAnswer;
use App\Chatbot\Entity\AiProvider;
use App\Chatbot\Enum\ProviderFailure;
use App\Chatbot\Repository\AiProviderRepository;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

/**
 * Essaie les fournisseurs actifs dans l'ordre et passe au suivant dès que l'un ne répond pas.
 */
final class ProviderRelay
{
    private const int MAX_TOKENS = 300;

    private const int DEFAULT_COOLDOWN = 60;

    private const int MAX_COOLDOWN = 86400;

    private const int TIME_BUDGET = 45;

    public function __construct(
        private readonly ProviderManager $providers,
        private readonly AiProviderRepository $repository,
        private readonly ApiKeyVault $vault,
        private readonly ChatCompletionClient $client,
    ) {
    }

    /** @param list<array{role: string, content: string}> $messages */
    public function ask(array $messages): ?RelayedAnswer
    {
        $started = time();
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        foreach ($this->providers->cards() as $card) {
            $provider = $card->provider;
            if (!$provider->isActive || $card->limitReached() || ($provider->cooldownUntil ?? '') > $now) {
                continue;
            }
            if (time() - $started >= self::TIME_BUDGET) {
                break;
            }
            $result = $this->call($provider, $messages);
            if ($result->failure === null) {
                $this->repository->clearFailure($provider->id);

                return new RelayedAnswer($provider->id, $result);
            }
            $this->repository->recordFailure($provider->id, $result->failure->value, $this->cooldownUntil($result));
        }

        return null;
    }

    /** @param list<array{role: string, content: string}> $messages */
    private function call(AiProvider $provider, array $messages): CompletionResult
    {
        try {
            $key = $this->vault->open($provider->apiKeyCipher);
        } catch (RuntimeException) {
            return CompletionResult::failed(ProviderFailure::KeyUnavailable);
        }

        return $this->client->complete($provider->baseUrl, $provider->model, $key, $messages, self::MAX_TOKENS);
    }

    private function cooldownUntil(CompletionResult $result): ?string
    {
        if ($result->failure !== ProviderFailure::RateLimited) {
            return null;
        }
        $seconds = min(self::MAX_COOLDOWN, max(1, $result->retryAfter ?? self::DEFAULT_COOLDOWN));

        return gmdate('Y-m-d H:i:s', time() + $seconds);
    }
}
