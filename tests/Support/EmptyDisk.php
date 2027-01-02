<?php

declare(strict_types=1);

namespace App\Tests\Support;

/**
 * Système de fichiers factice : les écritures réussissent, mais rien n'est conservé.
 */
final class EmptyDisk
{
    /** @var resource|null Contexte fourni par PHP. */
    public $context;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        return true;
    }

    public function stream_write(string $data): int
    {
        return strlen($data);
    }

    public function stream_flush(): bool
    {
        return true;
    }

    public function stream_close(): void
    {
    }

    /** @return array<string, int> */
    public function url_stat(string $path, int $flags): array
    {
        return ['mode' => str_ends_with($path, '.webp') ? 0100644 : 0040755, 'size' => 0];
    }

    public function unlink(string $path): bool
    {
        return true;
    }
}
