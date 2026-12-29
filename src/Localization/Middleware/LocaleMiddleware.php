<?php

declare(strict_types=1);

namespace App\Localization\Middleware;

use App\Core\Http\Cookie;
use App\Core\Http\MiddlewareInterface;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Localization\Service\LocaleProvider;
use Closure;

/**
 * Détermine la langue courante (?lang=, cookie pv_lang, sinon défaut) sans toucher à /admin.
 */
final class LocaleMiddleware implements MiddlewareInterface
{
    public const string COOKIE_NAME = 'pv_lang';

    private const int COOKIE_TTL_SECONDS = 15552000;

    public function __construct(
        private readonly LocaleProvider $locales,
    ) {
    }

    public function process(Request $request, Closure $next): Response
    {
        $path = $request->path();
        $defaultCode = $this->locales->default()->code;
        if ($path === '/admin' || str_starts_with($path, '/admin/')) {
            $this->locales->setCurrent($defaultCode);

            return $next($request->withAttribute('_locale', $defaultCode));
        }

        $activeCodes = $this->activeCodeMap();
        $queryLang = $this->readQueryLang($request);
        $cookieToWrite = null;

        if ($queryLang !== null && isset($activeCodes[$queryLang])) {
            $chosen = $queryLang;
            $cookieToWrite = $chosen;
            if ($chosen === $defaultCode && in_array($request->method(), ['GET', 'HEAD'], true)) {
                return $this->redirectWithoutLang($request, $chosen);
            }
        } else {
            $cookieLang = strtolower(trim((string) $request->cookie(self::COOKIE_NAME, '')));
            $chosen = isset($activeCodes[$cookieLang]) ? $cookieLang : $defaultCode;
        }

        $this->locales->setCurrent($chosen);
        $response = $next($request->withAttribute('_locale', $chosen));

        if ($cookieToWrite !== null) {
            $response = $response->withCookie($this->buildCookie($cookieToWrite, $request->isHttps()));
        }

        return $response;
    }

    /**
     * @return array<string, true>
     */
    private function activeCodeMap(): array
    {
        $map = [];
        foreach ($this->locales->active() as $locale) {
            $map[$locale->code] = true;
        }

        return $map;
    }

    private function readQueryLang(Request $request): ?string
    {
        $raw = $request->query('lang');
        if (!is_string($raw)) {
            return null;
        }

        $normalized = strtolower(trim($raw));

        return $normalized !== '' ? $normalized : null;
    }

    private function redirectWithoutLang(Request $request, string $localeCode): Response
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? $request->path());
        $query = (string) (parse_url($uri, PHP_URL_QUERY) ?? '');
        $params = [];
        if ($query !== '') {
            parse_str($query, $params);
        }
        unset($params['lang']);

        $cleanQuery = http_build_query($params);
        $destination = $request->path() . ($cleanQuery !== '' ? '?' . $cleanQuery : '');

        return (new RedirectResponse($destination, 301))
            ->withCookie($this->buildCookie($localeCode, $request->isHttps()));
    }

    private function buildCookie(string $localeCode, bool $isHttps): Cookie
    {
        return new Cookie(
            name: self::COOKIE_NAME,
            value: $localeCode,
            expires: time() + self::COOKIE_TTL_SECONDS,
            path: '/',
            secure: $isHttps,
            httpOnly: false,
            sameSite: 'Lax',
        );
    }
}
