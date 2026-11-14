<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Requête HTTP immuable construite à partir des superglobales.
 *
 * Le reste de l'application lit la requête via cet objet plutôt que via $_GET / $_POST / $_SERVER,
 * ce qui rend le code testable (une requête peut être fabriquée de toutes pièces dans un test).
 */
final class Request
{
    /**
     * @param array<string, mixed>  $query
     * @param array<string, mixed>  $post
     * @param array<string, string> $cookies
     * @param array<string, mixed>  $server
     * @param array<string, mixed>  $files   fichiers envoyés (structure de $_FILES)
     */
    public function __construct(
        public readonly string $method,
        public readonly string $uri,
        public readonly array $query = [],
        public readonly array $post = [],
        public readonly array $cookies = [],
        public readonly array $server = [],
        public readonly array $files = [],
        private readonly ?string $rawBody = null,
    ) {}

    public static function fromGlobals(): self
    {
        $query = $_GET;
        // Certains serveurs (FastCGI mal configuré) ne remplissent pas $_GET : on le reconstruit depuis QUERY_STRING.
        if ($query === [] && !empty($_SERVER['QUERY_STRING'])) {
            parse_str((string) $_SERVER['QUERY_STRING'], $query);
        }

        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            (string) ($_SERVER['REQUEST_URI'] ?? '/'),
            $query,
            $_POST,
            array_map('strval', $_COOKIE),
            $_SERVER,
            $_FILES,
        );
    }

    /** Chemin décodé, sans chaîne de requête (« / » par défaut). */
    public function path(): string
    {
        $path = rawurldecode((string) parse_url($this->uri, PHP_URL_PATH));

        return $path !== '' ? $path : '/';
    }

    public function queryString(): string
    {
        return (string) ($this->server['QUERY_STRING'] ?? '');
    }

    public function query(string $key, string $default = ''): string
    {
        $v = $this->query[$key] ?? null;

        return is_scalar($v) ? (string) $v : $default;
    }

    public function post(string $key, string $default = ''): string
    {
        $v = $this->post[$key] ?? null;

        return is_scalar($v) ? (string) $v : $default;
    }

    /**
     * Fichier envoyé sous ce nom (tableau au format de $_FILES), ou tableau vide.
     *
     * @return array<mixed>
     */
    public function file(string $key): array
    {
        $file = $this->files[$key] ?? null;

        return is_array($file) ? $file : [];
    }

    public function header(string $name): string
    {
        $key = 'HTTP_'.strtoupper(str_replace('-', '_', $name));

        return (string) ($this->server[$key] ?? '');
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    public function rawBody(): string
    {
        return $this->rawBody ?? (string) file_get_contents('php://input');
    }

    public function clientIp(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '');
    }
}
