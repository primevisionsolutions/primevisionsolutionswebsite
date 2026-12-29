<?php

declare(strict_types=1);

namespace App\Core\Cache;

/**
 * Cache de fichiers JSON à durée limitée avec écriture atomique par renommage.
 */
final class FileCache
{
    public function __construct(
        private readonly string $cacheDir,
    ) {
    }

    public function get(string $key): mixed
    {
        $file = $this->path($key);
        if (!is_file($file)) {
            return null;
        }

        $raw = file_get_contents($file);
        if ($raw === false || $raw === '') {
            return null;
        }

        $payload = json_decode($raw, true);
        if (!is_array($payload) || !isset($payload['expires_at']) || !array_key_exists('value', $payload)) {
            return null;
        }

        if ((int) $payload['expires_at'] < time()) {
            unlink($file);

            return null;
        }

        return $payload['value'];
    }

    public function set(string $key, mixed $value, int $ttlSeconds): void
    {
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0750, true);
        }

        $payload = json_encode(
            [
                'expires_at' => time() + max(0, $ttlSeconds),
                'value' => $value,
            ],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );

        $target = $this->path($key);
        $tmp = $target . '.' . bin2hex(random_bytes(8)) . '.tmp';
        file_put_contents($tmp, $payload, LOCK_EX);
        rename($tmp, $target);
    }

    public function delete(string $key): void
    {
        $file = $this->path($key);
        if (is_file($file)) {
            unlink($file);
        }
    }

    private function path(string $key): string
    {
        $hash = hash('sha256', $key);

        return rtrim($this->cacheDir, '/\\') . DIRECTORY_SEPARATOR . $hash . '.json';
    }
}
