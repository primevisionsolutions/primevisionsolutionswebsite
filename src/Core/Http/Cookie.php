<?php

declare(strict_types=1);

namespace App\Core\Http;

/**
 * Représente un cookie HTTP à envoyer avec une réponse.
 */
final readonly class Cookie
{
    public function __construct(
        public string $name,
        public string $value,
        public int $expires = 0,
        public string $path = '/',
        public string $domain = '',
        public bool $secure = true,
        public bool $httpOnly = true,
        public string $sameSite = 'Lax',
    ) {
    }

    public function toHeaderValue(): string
    {
        $parts = [sprintf('%s=%s', $this->name, rawurlencode($this->value))];
        if ($this->expires > 0) {
            $parts[] = 'Expires=' . gmdate('D, d M Y H:i:s \G\M\T', $this->expires);
            $maxAge = max(0, $this->expires - time());
            $parts[] = 'Max-Age=' . $maxAge;
        }
        $parts[] = 'Path=' . $this->path;
        if ($this->domain !== '') {
            $parts[] = 'Domain=' . $this->domain;
        }
        if ($this->secure) {
            $parts[] = 'Secure';
        }
        if ($this->httpOnly) {
            $parts[] = 'HttpOnly';
        }
        if ($this->sameSite !== '') {
            $parts[] = 'SameSite=' . $this->sameSite;
        }

        return implode('; ', $parts);
    }
}
