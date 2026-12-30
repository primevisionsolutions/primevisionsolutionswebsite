<?php

declare(strict_types=1);

namespace App\Core\Security;

use App\Core\Database\Database;
use InvalidArgumentException;

/**
 * Limite le nombre d'essais par fenêtre glissante dans la table rate_limit_hit.
 */
final class RateLimiter
{
    /**
     * @param array<string, array{max: int, window: int}> $limits
     */
    public function __construct(
        private readonly Database $database,
        private readonly array $limits,
    ) {
    }

    public function consume(string $limiter, string $keyHash): bool
    {
        $rule = $this->limits[$limiter] ?? null;
        if ($rule === null) {
            throw new InvalidArgumentException(sprintf('Limiteur inconnu : %s', $limiter));
        }

        $now = time();
        $windowStart = $now - $rule['window'];

        $this->database->execute(
            'INSERT INTO rate_limit_hit (limiter, key_hash, created_at) VALUES (:limiter, :key_hash, :created_at)',
            [
                'limiter' => $limiter,
                'key_hash' => $keyHash,
                'created_at' => $now,
            ],
        );
        $hitId = $this->database->lastInsertId();

        $row = $this->database->fetchOne(
            'SELECT COUNT(*) AS total FROM rate_limit_hit
             WHERE limiter = :limiter AND key_hash = :key_hash AND created_at > :window_start',
            [
                'limiter' => $limiter,
                'key_hash' => $keyHash,
                'window_start' => $windowStart,
            ],
        );
        $count = (int) ($row['total'] ?? 0);

        if ($count > $rule['max']) {
            $this->database->execute('DELETE FROM rate_limit_hit WHERE id = :id', ['id' => $hitId]);

            return false;
        }

        if (random_int(1, 100) === 1) {
            $this->purgeExpired($now);
        }

        return true;
    }

    /**
     * Retire l'essai le plus récent enregistré pour ce couple limiteur / clé.
     */
    public function release(string $limiter, string $keyHash): void
    {
        $this->database->execute(
            'DELETE FROM rate_limit_hit WHERE limiter = :limiter AND key_hash = :key_hash ORDER BY id DESC LIMIT 1',
            [
                'limiter' => $limiter,
                'key_hash' => $keyHash,
            ],
        );
    }

    /**
     * Retire tous les essais enregistrés pour ce couple limiteur / clé.
     */
    public function clear(string $limiter, string $keyHash): void
    {
        $this->database->execute(
            'DELETE FROM rate_limit_hit WHERE limiter = :limiter AND key_hash = :key_hash',
            [
                'limiter' => $limiter,
                'key_hash' => $keyHash,
            ],
        );
    }

    private function purgeExpired(int $now): void
    {
        $maxWindow = 3600;
        foreach ($this->limits as $rule) {
            $maxWindow = max($maxWindow, $rule['window']);
        }

        $this->database->execute(
            'DELETE FROM rate_limit_hit WHERE created_at <= :cutoff',
            ['cutoff' => $now - $maxWindow],
        );
    }
}
