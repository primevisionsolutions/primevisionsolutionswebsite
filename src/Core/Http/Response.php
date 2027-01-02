<?php

declare(strict_types=1);

namespace App\Core\Http;

/**
 * Représente une réponse HTTP à renvoyer au client.
 */
class Response
{
    /** @var array<string, string> */
    private array $headers;

    /** @var list<Cookie> */
    private array $cookies;

    /**
     * @param array<string, string> $headers
     * @param list<Cookie> $cookies
     */
    public function __construct(
        private readonly string $content = '',
        private readonly int $statusCode = 200,
        array $headers = [],
        array $cookies = [],
    ) {
        $this->headers = $headers;
        $this->cookies = $cookies;
    }

    public static function html(string $content, int $statusCode = 200): self
    {
        return new self(
            content: $content,
            statusCode: $statusCode,
            headers: ['Content-Type' => 'text/html; charset=utf-8'],
        );
    }

    public static function text(string $content, int $statusCode = 200): self
    {
        return new self(
            content: $content,
            statusCode: $statusCode,
            headers: ['Content-Type' => 'text/plain; charset=utf-8'],
        );
    }

    public function content(): string
    {
        return $this->content;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    /**
     * @return list<Cookie>
     */
    public function cookies(): array
    {
        return $this->cookies;
    }

    public function withHeader(string $name, string $value): static
    {
        $clone = clone $this;
        $clone->headers[$name] = $value;

        return $clone;
    }

    public function withCookie(Cookie $cookie): static
    {
        $clone = clone $this;
        $clone->cookies[] = $cookie;

        return $clone;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            header_remove('X-Powered-By');
            http_response_code($this->statusCode);
            foreach ($this->headers as $name => $value) {
                header(sprintf('%s: %s', $name, $value), true);
            }
            foreach ($this->cookies as $cookie) {
                header('Set-Cookie: ' . $cookie->toHeaderValue(), false);
            }
        }

        echo $this->content;
    }
}
