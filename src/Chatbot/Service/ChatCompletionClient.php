<?php

declare(strict_types=1);

namespace App\Chatbot\Service;

use App\Chatbot\Dto\CompletionResult;
use App\Chatbot\Enum\ProviderFailure;
use App\Core\Http\JsonPosterInterface;
use App\Shared\Security\UnsafeAddressException;
use RuntimeException;

/**
 * Seul adaptateur : format OpenAI « POST {base}/chat/completions », commun à tous les fournisseurs.
 */
final class ChatCompletionClient
{
    private const int TIMEOUT_SECONDS = 20;

    public function __construct(
        private readonly JsonPosterInterface $poster,
        private readonly ProviderUrlPolicy $urlPolicy,
    ) {
    }

    /**
     * @param list<array{role: string, content: string}> $messages
     */
    public function complete(
        string $baseUrl,
        string $model,
        #[\SensitiveParameter] string $apiKey,
        array $messages,
        int $maxTokens,
    ): CompletionResult {
        try {
            $pinnedIp = $this->urlPolicy->pinnedAddress($baseUrl);
        } catch (UnsafeAddressException) {
            return CompletionResult::failed(ProviderFailure::UnsafeUrl);
        }

        $start = microtime(true);
        try {
            $response = $this->poster->postJson(
                rtrim($baseUrl, '/') . '/chat/completions',
                ['model' => $model, 'messages' => $messages, 'max_tokens' => $maxTokens],
                ['Authorization' => 'Bearer ' . $apiKey],
                self::TIMEOUT_SECONDS,
                $pinnedIp,
            );
        } catch (RuntimeException $exception) {
            $failure = $exception->getCode() === CURLE_OPERATION_TIMEDOUT
                ? ProviderFailure::Timeout
                : ProviderFailure::Unusable;

            return CompletionResult::failed($failure, $this->elapsed($start));
        }

        return $this->read($response['status'], $response['body'], $this->elapsed($start), $response['retryAfter'] ?? null);
    }

    private function read(int $status, string $body, int $durationMs, ?int $retryAfter): CompletionResult
    {
        $failure = match (true) {
            $status === 401, $status === 403 => ProviderFailure::Unauthorized,
            $status === 402 => ProviderFailure::PaymentRequired,
            $status === 429 => ProviderFailure::RateLimited,
            $status >= 500 => ProviderFailure::ServerError,
            $status !== 200 => ProviderFailure::Unusable,
            default => null,
        };
        $data = $failure === null ? json_decode($body, true) : null;
        if ($failure !== null || !is_array($data) || !is_array($data['choices'] ?? null)) {
            return CompletionResult::failed($failure ?? ProviderFailure::Unusable, $durationMs, $retryAfter);
        }

        $content = $data['choices'][0]['message']['content'] ?? null;
        $text = is_string($content) ? trim($content) : '';
        if ($text === '') {
            return CompletionResult::failed(ProviderFailure::EmptyResponse, $durationMs);
        }

        $sent = $data['usage']['prompt_tokens'] ?? null;
        $received = $data['usage']['completion_tokens'] ?? null;

        return new CompletionResult(
            $text,
            null,
            $durationMs,
            is_int($sent) ? $sent : null,
            is_int($received) ? $received : null,
        );
    }

    private function elapsed(float $start): int
    {
        return (int) round((microtime(true) - $start) * 1000);
    }
}
