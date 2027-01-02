<?php

declare(strict_types=1);

namespace App\Core\Http;

/**
 * Représente la requête HTTP entrante. L'adresse IP provient exclusivement de REMOTE_ADDR.
 */
final class Request
{
    /** @var array<string, string> */
    private readonly array $headers;

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, string> $cookies
     * @param array<string, string> $headers
     * @param array<string, UploadedFile> $files
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query = [],
        private readonly array $post = [],
        private readonly array $cookies = [],
        array $headers = [],
        private readonly array $files = [],
        private readonly string $body = '',
        private readonly string $remoteAddr = '',
        private readonly bool $isHttps = false,
        private array $attributes = [],
    ) {
        $normalized = [];
        foreach ($headers as $name => $value) {
            $normalized[strtolower((string) $name)] = $value;
        }
        $this->headers = $normalized;
    }

    public static function fromGlobals(): self
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $rawPath = (string) (parse_url($uri, PHP_URL_PATH) ?: '/');
        $path = '/' . ltrim($rawPath, '/');
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;

        return new self(
            method: $method,
            path: $path,
            query: $_GET,
            post: $_POST,
            cookies: self::extractCookies($_COOKIE),
            headers: self::extractHeaders($_SERVER),
            files: self::extractFiles($_FILES),
            body: (string) file_get_contents('php://input'),
            remoteAddr: trim((string) ($_SERVER['REMOTE_ADDR'] ?? '')),
            isHttps: $isHttps,
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function allPost(): array
    {
        return $this->post;
    }

    public function cookie(string $key, ?string $default = null): ?string
    {
        return $this->cookies[$key] ?? $default;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function file(string $key): ?UploadedFile
    {
        return $this->files[$key] ?? null;
    }

    public function body(): string
    {
        return $this->body;
    }

    /**
     * Décode le corps JSON dans la limite d'octets indiquée.
     *
     * @return array<string, mixed>|null
     */
    public function json(int $maxBytes = 65536, int $maxDepth = 20): ?array
    {
        if ($this->body === '' || strlen($this->body) > $maxBytes) {
            return null;
        }
        $decoded = json_decode($this->body, true, max(1, $maxDepth));

        return is_array($decoded) ? $decoded : null;
    }

    public function ip(): string
    {
        return $this->remoteAddr;
    }

    public function isHttps(): bool
    {
        return $this->isHttps;
    }

    public function isJson(): bool
    {
        $contentType = strtolower((string) $this->header('content-type', ''));
        $accept = strtolower((string) $this->header('accept', ''));

        return str_contains($contentType, 'application/json') || str_contains($accept, 'application/json');
    }

    public function attribute(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }

    public function withAttribute(string $key, mixed $value): self
    {
        $clone = clone $this;
        $clone->attributes[$key] = $value;

        return $clone;
    }

    /**
     * @param array<string, mixed> $server
     * @return array<string, string>
     */
    private static function extractHeaders(array $server): array
    {
        $headers = [];
        foreach ($server as $key => $value) {
            if (!is_string($value)) {
                continue;
            }
            $headerKey = (string) $key;
            if (str_starts_with($headerKey, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($headerKey, 5)));
                $headers[$name] = $value;
            } elseif ($headerKey === 'CONTENT_TYPE' || $headerKey === 'CONTENT_LENGTH') {
                $name = strtolower(str_replace('_', '-', $headerKey));
                $headers[$name] = $value;
            }
        }

        return $headers;
    }

    /**
     * @param array<mixed> $rawCookies
     * @return array<string, string>
     */
    private static function extractCookies(array $rawCookies): array
    {
        $cookies = [];
        foreach ($rawCookies as $name => $value) {
            if (is_string($value)) {
                $cookies[(string) $name] = $value;
            }
        }

        return $cookies;
    }

    /**
     * @param array<string, mixed> $rawFiles
     * @return array<string, UploadedFile>
     */
    private static function extractFiles(array $rawFiles): array
    {
        $files = [];
        foreach ($rawFiles as $key => $info) {
            if (!is_array($info) || is_array($info['name'] ?? null)) {
                continue;
            }
            $files[$key] = new UploadedFile(
                originalName: (string) ($info['name'] ?? ''),
                tmpPath: (string) ($info['tmp_name'] ?? ''),
                clientMimeType: (string) ($info['type'] ?? ''),
                size: (int) ($info['size'] ?? 0),
                error: (int) ($info['error'] ?? UPLOAD_ERR_NO_FILE),
            );
        }

        return $files;
    }
}
