<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

use App\Chatbot\Dto\CompletionResult;
use App\Chatbot\Entity\AiProvider;
use App\Chatbot\Enum\ProviderFailure;
use RuntimeException;

/**
 * Envoie une vraie question très courte à un fournisseur, pour vérifier son adresse, son modèle et sa clé.
 */
final class ProviderTester
{
    private const string PROMPT = 'Réponds par le seul mot : OK';

    /** Marge pour les modèles qui consomment des jetons avant de répondre. */
    private const int MAX_TOKENS = 200;

    public function __construct(
        private readonly ChatCompletionClient $client,
        private readonly ApiKeyVault $vault,
    ) {
    }

    public function test(AiProvider $provider): CompletionResult
    {
        try {
            $apiKey = $this->vault->open($provider->apiKeyCipher);
        } catch (RuntimeException) {
            return CompletionResult::failed(ProviderFailure::KeyUnavailable);
        }

        return $this->client->complete(
            $provider->baseUrl,
            $provider->model,
            $apiKey,
            [['role' => 'user', 'content' => self::PROMPT]],
            self::MAX_TOKENS,
        );
    }
}
