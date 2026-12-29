<?php

declare(strict_types=1);

namespace App\Shared\Http;

use App\Core\Http\JsonResponse;

/**
 * Construit les réponses JSON normalisées des formulaires ({ok, message, field?, ref?}).
 */
final class JsonResult
{
    public static function ok(string $message, ?string $ref = null, int $statusCode = 200): JsonResponse
    {
        $payload = [
            'ok' => true,
            'message' => $message,
        ];
        if ($ref !== null && $ref !== '') {
            $payload['ref'] = $ref;
        }

        return new JsonResponse($payload, $statusCode);
    }

    public static function error(string $message, ?string $field = null, int $statusCode = 422): JsonResponse
    {
        $payload = [
            'ok' => false,
            'message' => $message,
        ];
        if ($field !== null && $field !== '') {
            $payload['field'] = $field;
        }

        return new JsonResponse($payload, $statusCode);
    }
}
