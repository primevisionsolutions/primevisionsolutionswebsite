<?php

declare(strict_types=1);

namespace App\Newsletter\Enum;

/**
 * Statuts d'une inscription à la newsletter (double consentement).
 */
enum SubscriberStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Unsubscribed = 'unsubscribed';

    public function labelKey(): string
    {
        return match ($this) {
            self::Pending => 'admin.newsletter.status.pending',
            self::Confirmed => 'admin.newsletter.status.confirmed',
            self::Unsubscribed => 'admin.newsletter.status.unsubscribed',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Confirmed => 'active',
            self::Pending => 'warning',
            self::Unsubscribed => 'default',
        };
    }
}
