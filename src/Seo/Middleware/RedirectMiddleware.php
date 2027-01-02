<?php

declare(strict_types=1);

namespace App\Seo\Middleware;

use App\Core\Config\Config;
use App\Core\Http\MiddlewareInterface;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Seo\Repository\RedirectRepository;
use Closure;

/**
 * Mène une ancienne adresse à la bonne en un seul trajet : domaine, index.php, barre finale, puis table redirect.
 */
final class RedirectMiddleware implements MiddlewareInterface
{
    /** Redirections permanentes de docs/01-ANALYSE-TECHNIQUE.md et anciennes images (lot 6). */
    private const array PERMANENT = [
        '/carriere' => '/carrieres',
        '/assets/img/og-image.png' => '/assets/images/partage/og-defaut.png',
        '/assets/img/logo-full.png' => '/assets/images/logo/logo-couleur.png',
    ];

    /** Dossiers réels : Apache y remet la barre finale, la retirer créerait une boucle. */
    private const array REAL_DIRECTORIES = ['/assets', '/media'];

    private const array ALLOWED_STATUSES = [301, 302, 307, 308];

    private const int MAX_STEPS = 10;

    public function __construct(
        private readonly RedirectRepository $redirects,
        private readonly Config $config,
    ) {
    }

    public function process(Request $request, Closure $next): Response
    {
        $path = $request->path();
        $origin = $this->canonicalOrigin($request);
        $target = ['path' => $path, 'status' => 301];
        if (in_array($request->method(), ['GET', 'HEAD'], true) && $this->isRewritable($path)) {
            $target = $this->resolve($path);
        }
        if ($origin === '' && $target['path'] === $path) {
            return $next($request);
        }

        return new RedirectResponse($origin . $target['path'] . $this->queryString(), $target['status']);
    }

    /**
     * Rend l'adresse du site si la requête arrive en http ou avec www, sinon une chaîne vide.
     */
    private function canonicalOrigin(Request $request): string
    {
        $baseUrl = rtrim($this->config->string('url'), '/');
        if (!str_starts_with($baseUrl, 'https://')) {
            return '';
        }
        $canonicalHost = strtolower((string) parse_url($baseUrl, PHP_URL_HOST));
        $host = strtolower((string) preg_replace('/:\d+$/', '', (string) $request->header('host', '')));
        $isCanonical = $host === $canonicalHost && $request->isHttps();

        return !$isCanonical && in_array($host, [$canonicalHost, 'www.' . $canonicalHost], true) ? $baseUrl : '';
    }

    private function isRewritable(string $path): bool
    {
        if (!$this->isInternal($path)) {
            return false;
        }
        if (isset(self::PERMANENT[$path])) {
            return true;
        }
        foreach (self::REAL_DIRECTORIES as $directory) {
            if ($path === $directory || str_starts_with($path, $directory . '/')) {
                return false;
            }
        }

        return true;
    }

    /**
     * Suit les redirections jusqu'à la dernière adresse. Une boucle est ignorée.
     *
     * @return array{path: string, status: int}
     */
    private function resolve(string $path): array
    {
        $start = $this->normalize($path);
        $current = $start;
        $status = 301;
        $visited = [$start => true];
        for ($step = 0; $step < self::MAX_STEPS; $step++) {
            $following = $this->findNext($current);
            if ($following === null) {
                return ['path' => $current, 'status' => $status];
            }
            if (isset($visited[$following['path']])) {
                break;
            }
            $current = $following['path'];
            $status = $following['status'] === 301 ? $status : $following['status'];
            $visited[$current] = true;
        }

        return ['path' => $start, 'status' => 301];
    }

    /**
     * @return array{path: string, status: int}|null
     */
    private function findNext(string $path): ?array
    {
        if (isset(self::PERMANENT[$path])) {
            return ['path' => self::PERMANENT[$path], 'status' => 301];
        }
        if ($path === '/admin' || str_starts_with($path, '/admin/')) {
            return null;
        }
        $redirect = $this->redirects->findByFromPath($path);
        if ($redirect === null || !$this->isInternal($redirect->toPath)) {
            return null;
        }

        return [
            'path' => $this->normalize($redirect->toPath),
            'status' => in_array($redirect->statusCode, self::ALLOWED_STATUSES, true) ? $redirect->statusCode : 301,
        ];
    }

    private function normalize(string $path): string
    {
        $clean = rtrim($path, '/');
        if (str_ends_with(strtolower($clean), '/index.php')) {
            $clean = rtrim(substr($clean, 0, -strlen('/index.php')), '/');
        }

        return $clean !== '' ? $clean : '/';
    }

    /**
     * Refuse toute adresse qu'un navigateur pourrait lire comme un autre site.
     */
    private function isInternal(string $path): bool
    {
        return str_starts_with($path, '/')
            && !str_starts_with($path, '//')
            && preg_match('/[\\\\\x00-\x20\x7F]/', $path) !== 1;
    }

    private function queryString(): string
    {
        $query = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY);

        return $query !== '' ? '?' . $query : '';
    }
}
