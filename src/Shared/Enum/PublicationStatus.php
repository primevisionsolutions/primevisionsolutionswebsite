<?php

declare(strict_types=1);

namespace App\Shared\Enum;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Statut de publication stocké en base (« Programmé » est déduit d'une date future).
 */
enum PublicationStatus: string
{
    case Draft = 'draft';
    case Published = 'published';

    public function isOnline(?string $publishedAtUtc, ?DateTimeImmutable $nowUtc = null): bool
    {
        if ($this !== self::Published || $publishedAtUtc === null || trim($publishedAtUtc) === '') {
            return false;
        }

        $published = $this->parseUtc($publishedAtUtc);
        if ($published === null) {
            return false;
        }

        $reference = $nowUtc ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));

        return $published <= $reference;
    }

    public function displayState(?string $publishedAtUtc, ?DateTimeImmutable $nowUtc = null): string
    {
        if ($this !== self::Published) {
            return 'draft';
        }

        if ($publishedAtUtc === null || trim($publishedAtUtc) === '') {
            return 'published';
        }

        return $this->isOnline($publishedAtUtc, $nowUtc) ? 'published' : 'scheduled';
    }

    public function labelKey(?string $publishedAtUtc = null, ?DateTimeImmutable $nowUtc = null): string
    {
        return 'admin.publish.status.' . $this->displayState($publishedAtUtc, $nowUtc);
    }

    public function badgeTone(?string $publishedAtUtc = null, ?DateTimeImmutable $nowUtc = null): string
    {
        return match ($this->displayState($publishedAtUtc, $nowUtc)) {
            'published' => 'active',
            'scheduled' => 'warning',
            default => 'default',
        };
    }

    private function parseUtc(string $value): ?DateTimeImmutable
    {
        try {
            return new DateTimeImmutable($value, new DateTimeZone('UTC'));
        } catch (Throwable) {
            return null;
        }
    }
}
