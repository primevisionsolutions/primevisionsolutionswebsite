<?php

declare(strict_types=1);

namespace App\Core\Security;

use App\Core\Http\MiddlewareInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use Closure;

/**
 * Applique les en-têtes HTTP de sécurité et une CSP à jeton unique par requête.
 */
final class SecurityHeadersMiddleware implements MiddlewareInterface
{
    /**
     * @param array<string, mixed> $securityConfig
     */
    public function __construct(
        private readonly array $securityConfig,
        private readonly string $env,
    ) {
    }

    public function process(Request $request, Closure $next): Response
    {
        $nonce = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
        $request = $request->withAttribute('csp_nonce', $nonce);
        $response = $next($request);

        $response = $response
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('X-Frame-Options', (string) ($this->securityConfig['frame_options'] ?? 'DENY'))
            ->withHeader('Referrer-Policy', (string) ($this->securityConfig['referrer_policy'] ?? 'strict-origin-when-cross-origin'))
            ->withHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->withHeader('X-Permitted-Cross-Domain-Policies', 'none');

        $permissions = (string) ($this->securityConfig['permissions'] ?? '');
        if ($permissions !== '') {
            $response = $response->withHeader('Permissions-Policy', $permissions);
        }

        $csp = $this->buildCsp($nonce);
        if ($csp !== '') {
            $response = $response->withHeader('Content-Security-Policy', $csp);
        }

        $isProduction = $this->env === 'production';
        if ($isProduction && $request->isHttps() && !empty($this->securityConfig['hsts'])) {
            $hstsValue = (string) ($this->securityConfig['hsts_value'] ?? 'max-age=63072000; includeSubDomains; preload');
            $response = $response->withHeader('Strict-Transport-Security', $hstsValue);
        }

        return $response;
    }

    private function buildCsp(string $nonce): string
    {
        $directives = $this->securityConfig['csp'] ?? [];
        if (!is_array($directives) || $directives === []) {
            return '';
        }

        $parts = [];
        foreach ($directives as $directive => $sources) {
            if (!is_string($directive) || !is_array($sources)) {
                continue;
            }
            if ($directive === 'upgrade-insecure-requests' && $this->env !== 'production') {
                continue;
            }
            if ($directive === 'script-src') {
                $sources[] = sprintf("'nonce-%s'", $nonce);
            }
            $parts[] = trim($directive . ' ' . implode(' ', $sources));
        }

        return implode('; ', $parts);
    }
}
