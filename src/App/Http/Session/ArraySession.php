<?php

declare(strict_types=1);

namespace App\Http\Session;

/**
 * Session en mémoire (tests et scripts en ligne de commande).
 */
final class ArraySession implements Session
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(private array $data = [], private bool $active = false) {}

    public function start(): void
    {
        $this->active = true;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function clear(): void
    {
        $this->data = [];
    }

    public function remove(string $key): void
    {
        unset($this->data[$key]);
    }

    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $this->data[$key] ?? $default;
        unset($this->data[$key]);

        return $value;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->data;
    }
}
