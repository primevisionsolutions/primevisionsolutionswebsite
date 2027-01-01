<?php

declare(strict_types=1);

namespace App\Tests\Unit\Chatbot;

use App\Core\Http\JsonPosterInterface;
use RuntimeException;

/**
 * Client HTTP simulé : aucun appel réel, chaque envoi est conservé pour être contrôlé.
 */
final class FakeJsonPoster implements JsonPosterInterface
{
    /** @var list<array{url: string, payload: array<string, mixed>, headers: array<string, string>, timeout: int, pin: ?string}> */
    public array $calls = [];

    /** @var list<array{status: int, body: string, retryAfter?: ?int}|RuntimeException> réponses servies avant la réponse par défaut */
    public array $queue = [];

    public function __construct(
        public int $status = 200,
        public string $body = '{"choices":[{"message":{"content":"OK"}}],"usage":{"prompt_tokens":12,"completion_tokens":3}}',
        public ?RuntimeException $failure = null,
    ) {
    }

    public function postJson(
        string $url,
        array $payload,
        array $headers = [],
        int $timeoutSeconds = 20,
        ?string $pinnedIp = null,
    ): array {
        $this->calls[] = ['url' => $url, 'payload' => $payload, 'headers' => $headers, 'timeout' => $timeoutSeconds, 'pin' => $pinnedIp];
        $next = array_shift($this->queue);
        if ($next instanceof RuntimeException) {
            throw $next;
        }
        if ($next !== null) {
            return $next;
        }
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return ['status' => $this->status, 'body' => $this->body];
    }
}
