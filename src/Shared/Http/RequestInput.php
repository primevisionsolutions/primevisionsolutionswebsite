<?php

declare(strict_types=1);

namespace App\Shared\Http;

use App\Core\Http\Request;

/**
 * Lit les paramètres de requête et de formulaire en filtrant strictement les types non scalaires.
 */
final class RequestInput
{
    public function queryString(Request $request, string $key): string
    {
        $value = $request->query($key, '');

        return is_string($value) ? $value : '';
    }

    public function queryInt(Request $request, string $key, int $default = 1): int
    {
        $value = $request->query($key, $default);

        return (is_int($value) || (is_string($value) && ctype_digit($value))) ? (int) $value : $default;
    }

    public function postString(Request $request, string $key): string
    {
        $value = $request->post($key, '');

        return is_string($value) ? $value : '';
    }

    /**
     * Retourne true si la clé POST est absente (null), ou si elle contient une chaîne de caractères.
     */
    public function isOptionalPostStringValid(Request $request, string $key): bool
    {
        $value = $request->post($key);

        return $value === null || is_string($value);
    }

    public function postOptionalString(Request $request, string $key): ?string
    {
        $value = $request->post($key);

        return is_string($value) ? $value : null;
    }

    public function isRequiredPostString(Request $request, string $key): bool
    {
        return is_string($request->post($key));
    }

    public function buildFilterQuery(string $status, string $search, string $page = ''): string
    {
        $params = [];
        if ($status !== '') {
            $params['status'] = $status;
        }
        if ($search !== '') {
            $params['q'] = $search;
        }
        if ($page !== '' && $page !== '1') {
            $params['page'] = $page;
        }

        return $params !== [] ? '?' . http_build_query($params) : '';
    }

    public function buildPostFilterQuery(Request $request): string
    {
        return $this->buildFilterQuery(
            trim($this->postString($request, 'filter_status')),
            trim($this->postString($request, 'filter_q')),
            trim($this->postString($request, 'filter_page')),
        );
    }
}
