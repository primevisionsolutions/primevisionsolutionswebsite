<?php

declare(strict_types=1);

namespace App\Core\Http;

/**
 * Réponse HTTP au format JSON encodé en UTF-8.
 */
final class JsonResponse extends Response
{
    /**
     * @param array<mixed> $data
     * @param array<string, string> $headers
     */
    public function __construct(
        array $data,
        int $statusCode = 200,
        array $headers = [],
    ) {
        $payload = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $headers['Content-Type'] = 'application/json; charset=utf-8';

        parent::__construct($payload, $statusCode, $headers);
    }
}
