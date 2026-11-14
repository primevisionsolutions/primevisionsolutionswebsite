<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Réponse HTTP : statut, en-têtes et corps, envoyés en une seule fois par send().
 */
class Response
{
    /** @var array<string, string> */
    private array $headers = [];

    /** @var list<string> en-têtes déjà positionnés par PHP à retirer avant l'envoi */
    private array $removedHeaders = [];

    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        private string $body = '',
        private int $status = 200,
        array $headers = [],
    ) {
        foreach ($headers as $name => $value) {
            $this->setHeader($name, $value);
        }
    }

    /**
     * Réponse JSON (UTF-8 lisible, barres obliques non échappées).
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    public static function json(array $data, int $status = 200, array $headers = []): self
    {
        $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return new self($body, $status, ['Content-Type' => 'application/json; charset=utf-8'] + $headers);
    }

    /**
     * Corps déjà produit par une vue qui a elle-même positionné ses en-têtes avec header() : seuls le statut
     * et le corps sont transmis, les en-têtes existants sont conservés.
     */
    public static function passthrough(string $body, int $status): self
    {
        return new self($body, $status);
    }

    public static function redirect(string $location, int $status = 302): self
    {
        return new self('', $status, ['Location' => $location]);
    }

    public function setHeader(string $name, string $value): static
    {
        // Protection contre l'injection d'en-têtes (retours à la ligne interdits).
        $this->headers[$name] = str_replace(["\r", "\n"], '', $value);

        return $this;
    }

    public function withoutHeader(string $name): static
    {
        $this->removedHeaders[] = $name;
        unset($this->headers[$name]);

        return $this;
    }

    /** @return list<string> */
    public function removedHeaders(): array
    {
        return $this->removedHeaders;
    }

    public function status(): int
    {
        return $this->status;
    }

    /** Valeur d'un en-tête (nom insensible à la casse), ou chaîne vide. */
    public function header(string $name): string
    {
        foreach ($this->headers as $key => $value) {
            if (strcasecmp($key, $name) === 0) {
                return $value;
            }
        }

        return '';
    }

    public function body(): string
    {
        return $this->body;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function send(bool $withBody = true): void
    {
        if (!headers_sent()) {
            foreach ($this->removedHeaders as $name) {
                header_remove($name);
            }
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header($name.': '.$value, true);
            }
        }
        if ($withBody) {
            echo $this->body;
        }
    }
}
