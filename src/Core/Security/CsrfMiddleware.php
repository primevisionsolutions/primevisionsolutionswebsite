<?php

declare(strict_types=1);

namespace App\Core\Security;

use App\Core\Http\HttpException;
use App\Core\Http\MiddlewareInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use Closure;

/**
 * Contrôle la validité du jeton CSRF sur toutes les requêtes modifiant l'état.
 */
final class CsrfMiddleware implements MiddlewareInterface
{
    /** @var list<string> */
    private const array SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(
        private readonly CsrfTokens $tokens,
    ) {
    }

    public function process(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), self::SAFE_METHODS, true)) {
            return $next($request);
        }

        $token = $this->extractToken($request);
        $form = $request->post('_form');
        $valid = is_string($form) && $form !== ''
            ? $this->tokens->verify($form, $token)
            : $this->tokens->verifyAny($token);

        if (!$valid) {
            throw new HttpException(403, 'Jeton CSRF absent ou invalide.');
        }

        return $next($request);
    }

    private function extractToken(Request $request): string
    {
        $header = $request->header('X-CSRF-Token');
        if ($header !== null && trim($header) !== '') {
            return trim($header);
        }

        $postToken = $request->post('_token');
        if (is_string($postToken) && $postToken !== '') {
            return $postToken;
        }

        $json = $request->json();
        if (is_array($json) && is_string($json['_token'] ?? null)) {
            return $json['_token'];
        }

        return '';
    }
}
