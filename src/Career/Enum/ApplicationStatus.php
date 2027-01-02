<?php

declare(strict_types=1);

namespace App\Career\Enum;

/**
 * Statuts de suivi d'une candidature selon la maquette du dashboard.
 */
enum ApplicationStatus: string
{
    case New = 'new';
    case ToCall = 'to_call';
    case Interview = 'interview';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function labelKey(): string
    {
        return match ($this) {
            self::New => 'admin.applications.status.new',
            self::ToCall => 'admin.applications.status.to_call',
            self::Interview => 'admin.applications.status.interview',
            self::Accepted => 'admin.applications.status.accepted',
            self::Rejected => 'admin.applications.status.rejected',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::ToCall, self::Interview => 'info',
            self::Accepted => 'active',
            self::Rejected => 'default',
        };
    }
}
