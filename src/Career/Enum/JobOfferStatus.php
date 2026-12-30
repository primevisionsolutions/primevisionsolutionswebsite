<?php

declare(strict_types=1);

namespace App\Career\Enum;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Statut d'une offre d'emploi en base (brouillon, publiée ou fermée ; « Programmée » déduit de la date).
 */
enum JobOfferStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Closed = 'closed';

    public function isOnline(?string $publishedAtUtc, ?DateTimeImmutable $nowUtc = null): bool
    {
        if ($this !== self::Published || $publishedAtUtc === null || trim($publishedAtUtc) === '') {
            return false;
        }
        try {
            $published = new DateTimeImmutable($publishedAtUtc, new DateTimeZone('UTC'));
        } catch (Throwable) {
            return false;
        }

        return $published <= ($nowUtc ?? new DateTimeImmutable('now', new DateTimeZone('UTC')));
    }

    public function displayState(?string $publishedAtUtc, ?DateTimeImmutable $nowUtc = null): string
    {
        if ($this === self::Closed) {
            return 'closed';
        }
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
        $state = $this->displayState($publishedAtUtc, $nowUtc);

        return $state === 'closed' ? 'admin.jobs.status.closed' : 'admin.publish.status.' . $state;
    }

    public function badgeTone(?string $publishedAtUtc = null, ?DateTimeImmutable $nowUtc = null): string
    {
        return match ($this->displayState($publishedAtUtc, $nowUtc)) {
            'published' => 'active',
            'scheduled' => 'info',
            'closed' => 'default',
            default => 'warning',
        };
    }
}
