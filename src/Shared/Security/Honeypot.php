<?php

declare(strict_types=1);

namespace App\Shared\Security;

use App\Core\Http\Request;

/**
 * Détecte les soumissions automatisées ayant rempli le champ piège.
 */
final class Honeypot
{
    public const string DEFAULT_FIELD = 'website';

    public function isTriggered(Request $request, string $field = self::DEFAULT_FIELD): bool
    {
        $postValue = $request->post($field);
        if (is_string($postValue) && trim($postValue) !== '') {
            return true;
        }

        $json = $request->json();
        if (is_array($json) && is_string($json[$field] ?? null) && trim($json[$field]) !== '') {
            return true;
        }

        return false;
    }
}
