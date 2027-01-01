<?php

declare(strict_types=1);

namespace App\Core\Http;

/**
 * Envoi d'un corps JSON à un service externe, sans redirection.
 */
interface JsonPosterInterface
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $headers
     * @param ?string $pinnedIp adresse déjà contrôlée à laquelle la connexion est imposée
     * @return array{status: int, body: string, retryAfter?: ?int} retryAfter en secondes
     * @throws \RuntimeException en cas d'échec réseau ; le code est le numéro d'erreur cURL
     */
    public function postJson(
        string $url,
        array $payload,
        array $headers = [],
        int $timeoutSeconds = 20,
        ?string $pinnedIp = null,
    ): array;
}
